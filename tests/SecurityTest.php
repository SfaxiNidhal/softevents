<?php

namespace App\Tests;

use App\Entity\Event;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\TaskStatus;
use App\Enum\TeamRole;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityTest extends WebTestCase
{
    private const PASSWORD = 'Mot-de-passe-de-test';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private array $id = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get('doctrine.orm.entity_manager');
        $schema = new SchemaTool($this->em);
        $meta = $this->em->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($meta);
        $schema->createSchema($meta);
        static::getContainer()->get('cache.app')->clear();
        static::getContainer()->get('cache.rate_limiter')->clear();

        $hash = password_hash(self::PASSWORD, \PASSWORD_BCRYPT, ['cost' => 4]);
        $users = [];
        foreach (['root', 'chef', 'membre', 'intrus'] as $n) {
            $users[$n] = (new User())->setEmail("$n@test.fr")->setName(ucfirst($n))->setPassword($hash);
            $users[$n]->verified = true;
            $this->em->persist($users[$n]);
        }
        $users['root']->admin = true;
        $team = new Team();
        $team->name = 'Équipe';
        $team->add($users['chef'], TeamRole::Admin);
        $team->add($users['membre'], TeamRole::Member);
        $project = new Project();
        $project->name = 'Projet';
        $project->team = $team;
        $project->owner = $project->manager = $users['chef'];
        $event = new Event();
        $event->title = 'Réunion, budget; 2027';
        $event->team = $team;
        $event->owner = $users['chef'];
        $event->startAt = new \DateTimeImmutable('+2 hours');
        $event->endAt = new \DateTimeImmutable('+3 hours');
        $task = new Task();
        $task->title = 'Tâche';
        $task->project = $project;
        $task->assignee = $users['membre'];
        $task->dueAt = new \DateTimeImmutable('+5 hours');
        foreach ([$team, $project, $event, $task] as $o) {
            $this->em->persist($o);
        }
        $this->em->flush();
        $this->id = ['team' => $team->getId(), 'project' => $project->getId(), 'event' => $event->getId(), 'task' => $task->getId()];
        $this->em->clear();
    }

    private function user(string $n): User
    {
        return $this->em->getRepository(User::class)->findOneBy(['email' => "$n@test.fr"]);
    }

    private function as(string $n): void
    {
        $this->em->clear();
        $this->client->loginUser($this->user($n));
    }

    private function status(string $url, string $method = 'GET', array $data = []): int
    {
        $this->em->clear();
        $this->client->request($method, $url, $data);

        return $this->client->getResponse()->getStatusCode();
    }

    private function csrf(string $pageUrl): string
    {
        $this->em->clear();

        return $this->client->request('GET', $pageUrl)->filter('input[name=_token]')->first()->attr('value');
    }

    private function mailLink(): string
    {
        preg_match('#https?://[^/]+(/\S+)#', $this->getMailerMessage()->getTextBody(), $m);

        return $m[1];
    }

    private function login(string $email, string $password): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Se connecter', ['_username' => $email, '_password' => $password]);
        $this->client->followRedirect();
    }

    public function testAnonymousIsSentToLogin(): void
    {
        foreach (['/', '/events', '/projects', '/teams', '/calendar', '/profile', '/admin', '/events/'.$this->id['event']] as $url) {
            self::assertSame(302, $this->status($url), $url);
            self::assertStringEndsWith('/login', $this->client->getResponse()->headers->get('Location'));
        }
    }

    public function testSecurityHeaders(): void
    {
        $this->client->request('GET', '/login');
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
        self::assertStringContainsString("default-src 'self'", $this->client->getResponse()->headers->get('Content-Security-Policy'));
    }

    public function testRegistrationRequiresEmailVerification(): void
    {
        $this->client->request('GET', '/register');
        $form = ['form[name]' => 'Nouveau', 'form[email]' => 'Nouveau@Test.fr', 'form[password][first]' => self::PASSWORD, 'form[password][second]' => self::PASSWORD];
        $this->client->submitForm('Créer mon compte', $form);
        self::assertResponseRedirects('/login');
        self::assertEmailCount(1);
        $link = $this->mailLink();
        $this->em->clear();
        $u = $this->user('nouveau');
        self::assertFalse($u->verified);
        self::assertNotSame(self::PASSWORD, $u->getPassword());

        $this->login('nouveau@test.fr', self::PASSWORD);
        self::assertSelectorTextContains('.flash.error', 'non vérifiée');

        $this->client->request('GET', $link);
        $this->login('nouveau@test.fr', self::PASSWORD);
        self::assertSelectorTextContains('h1', 'Bonjour Nouveau');
    }

    public function testShortPasswordIsRefused(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Créer mon compte', ['form[name]' => 'A', 'form[email]' => 'a@test.fr', 'form[password][first]' => 'court', 'form[password][second]' => 'court']);
        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->em->getRepository(User::class)->findOneBy(['email' => 'a@test.fr']));
    }

    public function testLoginIsThrottled(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->login('chef@test.fr', 'faux');
        }
        $this->login('chef@test.fr', self::PASSWORD);
        self::assertSelectorTextContains('.flash.error', 'Trop de tentatives');
    }

    public function testDisabledAccountCannotLogin(): void
    {
        $u = $this->user('intrus');
        $u->active = false;
        $this->em->flush();
        $this->login('intrus@test.fr', self::PASSWORD);
        self::assertSelectorTextContains('.flash.error', 'désactivé');
    }

    public function testPasswordResetLinkWorksOnce(): void
    {
        $this->client->request('GET', '/password/forgot');
        $this->client->submitForm('Envoyer le lien', ['form[email]' => 'chef@test.fr']);
        self::assertEmailCount(1);
        $link = $this->mailLink();
        $this->client->request('GET', $link);
        $new = 'Un-nouveau-mot-de-passe';
        $this->client->submitForm('Enregistrer', ['form[password][first]' => $new, 'form[password][second]' => $new]);
        self::assertResponseRedirects('/login');
        $this->client->request('GET', $link);
        self::assertResponseRedirects('/password/forgot');
        $this->login('chef@test.fr', $new);
        self::assertSelectorTextContains('h1', 'Bonjour Chef');
    }

    public function testOutsiderSeesNothing(): void
    {
        $this->as('intrus');
        ['team' => $t, 'project' => $p, 'event' => $e, 'task' => $k] = $this->id;
        foreach (["/teams/$t", "/projects/$p", "/projects/$p/edit", "/projects/$p/tasks/new", "/events/$e", "/events/$e/edit", "/events/$e/calendar.ics", "/events/$e/attachment", "/tasks/$k", "/tasks/$k/edit", '/admin'] as $url) {
            self::assertSame(403, $this->status($url), $url);
        }
        $this->client->request('GET', '/events');
        self::assertSelectorTextNotContains('main', 'budget');
    }

    public function testMemberCanWorkButNotManage(): void
    {
        $this->as('membre');
        ['team' => $t, 'project' => $p, 'event' => $e, 'task' => $k] = $this->id;
        foreach (["/teams/$t", "/projects/$p", "/events/$e", "/tasks/$k"] as $url) {
            self::assertSame(200, $this->status($url), $url);
        }
        foreach (["/projects/$p/edit", "/events/$e/edit", "/tasks/$k/edit", "/projects/$p/tasks/new", '/admin'] as $url) {
            self::assertSame(403, $this->status($url), $url);
        }
        $token = $this->csrf("/tasks/$k");
        self::assertSame(403, $this->status("/projects/$p/delete", 'POST', ['_token' => $token]));
        self::assertSame(403, $this->status("/teams/$t/invite", 'POST', ['_token' => $token, 'email' => 'x@test.fr']));
        self::assertSame(302, $this->status("/tasks/$k/status", 'POST', ['_token' => $token, 'status' => 'done']));
        self::assertSame(TaskStatus::Done, $this->em->find(Task::class, $k)->status);
        self::assertSame(100, $this->em->find(Project::class, $p)->progress());
    }

    public function testActionsNeedPostAndCsrf(): void
    {
        $this->as('chef');
        $p = $this->id['project'];
        self::assertSame(405, $this->status("/projects/$p/delete"));
        self::assertSame(403, $this->status("/projects/$p/delete", 'POST', ['_token' => 'faux']));
        self::assertNotNull($this->em->find(Project::class, $p));
        $token = $this->csrf("/projects/$p");
        self::assertSame(302, $this->status("/projects/$p/delete", 'POST', ['_token' => $token]));
        self::assertNull($this->em->find(Project::class, $p));
    }

    public function testInvitationIsOnlyForItsRecipient(): void
    {
        $this->as('chef');
        $t = $this->id['team'];
        $token = $this->csrf("/teams/$t");
        $this->status("/teams/$t/invite", 'POST', ['_token' => $token, 'email' => 'intrus@test.fr']);
        self::assertEmailCount(1);
        $link = $this->mailLink();

        $this->as('root');
        self::assertSame(302, $this->status($link));

        $this->as('intrus');
        self::assertSame(200, $this->status($link));
        $this->client->submitForm('Accepter l\'invitation');
        self::assertSame(200, $this->status("/teams/$t"));
    }

    public function testRemovedMemberLosesAccess(): void
    {
        $this->as('chef');
        $t = $this->id['team'];
        $token = $this->csrf("/teams/$t");
        $member = $this->em->find(Team::class, $t)->membershipOf($this->user('membre'))->getId();
        self::assertSame(302, $this->status("/members/$member/remove", 'POST', ['_token' => $token]));
        self::assertNull($this->em->find(Task::class, $this->id['task'])->assignee);
        $this->as('membre');
        self::assertSame(403, $this->status('/events/'.$this->id['event']));
    }

    public function testLastAdminStays(): void
    {
        $this->as('chef');
        $t = $this->id['team'];
        $token = $this->csrf("/teams/$t");
        $member = $this->em->find(Team::class, $t)->membershipOf($this->user('chef'))->getId();
        $this->status("/members/$member/remove", 'POST', ['_token' => $token]);
        self::assertNotNull($this->em->find(Team::class, $t)->membershipOf($this->user('chef')));
    }

    public function testEventCreationValidationAndInvitation(): void
    {
        $this->as('chef');
        $this->client->request('GET', '/events/new');
        $this->client->submitForm('Enregistrer', ['event[title]' => '', 'event[startAt]' => '2027-03-02T10:00', 'event[endAt]' => '2027-03-02T09:00']);
        self::assertResponseStatusCodeSame(422);

        $this->client->submitForm('Enregistrer', ['event[title]' => 'Atelier', 'event[startAt]' => '2027-03-02T10:00', 'event[endAt]' => '2027-03-02T11:00', 'event[team]' => (string) $this->id['team']]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        $url = $this->client->getRequest()->getPathInfo();
        $this->status("$url/invite", 'POST', ['_token' => $this->csrf($url), 'users' => [$this->user('membre')->getId()]]);
        self::assertEmailCount(1);
        self::assertSame('evenement.ics', $this->getMailerMessage()->getAttachments()[0]->getFilename());
    }

    public function testCalendarExportAndFeed(): void
    {
        $this->as('membre');
        self::assertSame(200, $this->status('/events/'.$this->id['event'].'/calendar.ics'));
        self::assertStringContainsString('SUMMARY:Réunion\, budget\; 2027', $this->client->getResponse()->getContent());
        $feed = '/calendar/feed/'.$this->user('membre')->getFeedToken().'.ics';
        $this->client->getCookieJar()->clear();
        self::assertSame(200, $this->status($feed));
        self::assertStringContainsString('BEGIN:VEVENT', $this->client->getResponse()->getContent());
        self::assertSame(404, $this->status('/calendar/feed/'.str_repeat('0', 64).'.ics'));
    }

    public function testRemindersAreSentOnce(): void
    {
        $app = new \Symfony\Bundle\FrameworkBundle\Console\Application(static::$kernel);
        $command = new \Symfony\Component\Console\Tester\CommandTester($app->find('app:send-reminders'));
        $command->execute([]);
        self::assertStringContainsString('2 rappel(s)', $command->getDisplay());
        $command->execute([]);
        self::assertStringContainsString('0 rappel(s)', $command->getDisplay());
    }

    public function testAttachmentAcceptsOnlyPdfAndStaysPrivate(): void
    {
        $this->as('chef');
        $url = '/events/'.$this->id['event'].'/edit';
        $pdf = tempnam(sys_get_temp_dir(), 'p');
        file_put_contents($pdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        $txt = tempnam(sys_get_temp_dir(), 't');
        file_put_contents($txt, '<?php echo 1;');

        $this->em->clear();
        $form = $this->client->request('GET', $url)->selectButton('Enregistrer')->form();
        $form['event[file]']->upload($txt);
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);

        $this->em->clear();
        $form = $this->client->request('GET', $url)->selectButton('Enregistrer')->form();
        $form['event[file]']->upload($pdf);
        $this->client->submit($form);
        self::assertResponseRedirects();
        $event = $this->em->find(Event::class, $this->id['event']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{40}\.pdf$/', $event->attachment);
        $download = '/events/'.$this->id['event'].'/attachment';
        self::assertSame(200, $this->status($download));
        $this->as('intrus');
        self::assertSame(403, $this->status($download));
        unlink(static::getContainer()->getParameter('upload_dir').'/'.$event->attachment);
    }
}
