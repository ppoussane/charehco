<?php

use App\Models\User;
use App\Support\SiteTexts;
use Livewire\Livewire;

test('only the admin opens the site texts page', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.site-texts'))->assertOk();
    $this->actingAs(User::factory()->editor()->create())->get(route('admin.site-texts'))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('admin.site-texts'))->assertForbidden();
});

test('the list holds the texts of every public page, each once', function () {
    $pages = SiteTexts::pages();
    $all = collect($pages)->flatMap(fn ($page) => $page['keys']);

    expect($pages['home']['keys'])->toContain('Where architecture', 'View :n of :total')
        ->and($pages['competitions']['keys'])->toContain('Open for entries')
        ->and($pages['competition']['keys'])->toContain('Entries open on :date.')
        ->and($pages['contact']['keys'])->toContain('Send message', 'General question')
        ->and($pages['layout']['keys'])->toContain('Skip to content')
        ->and($all)->not->toContain('Leave this field empty')
        ->and($all->duplicates())->toBeEmpty();
});

test('changed texts show on the website in English and Farsi', function () {
    $id = SiteTexts::id('Where architecture');

    Livewire::actingAs(User::factory()->admin()->create())->test('pages::admin.site-texts')
        ->assertSet("texts.$id.en", 'Where architecture')
        ->set("texts.$id.en", 'Where ideas')
        ->set("texts.$id.fa", 'جایی که ایده‌ها')
        ->call('save')
        ->assertHasNoErrors();

    $this->withSession(['locale' => 'en'])->get(route('home'))
        ->assertSee('Where ideas')
        ->assertDontSee('Where architecture');

    $this->withSession(['locale' => 'fa'])->get(route('home'))
        ->assertSee('جایی که ایده‌ها');
});

test('an English change shows on Farsi pages while there is no Farsi for it', function () {
    SiteTexts::save(['en' => ['A text without Farsi' => 'Changed']]);

    expect(SiteTexts::apply('fa', []))->toBe(['A text without Farsi' => 'Changed'])
        ->and(SiteTexts::apply('fa', ['A text without Farsi' => 'فارسی']))->toBe(['A text without Farsi' => 'فارسی']);
});

test('placeholders the site fills in must stay in the text', function () {
    $id = SiteTexts::id('Entries open on :date.');

    Livewire::actingAs(User::factory()->admin()->create())->test('pages::admin.site-texts')
        ->set("texts.$id.en", 'Entries open soon.')
        ->call('save')
        ->assertHasErrors("texts.$id.en");

    expect(SiteTexts::overrides())->toBe([]);
});

test('an empty or unchanged field keeps the original text', function () {
    $id = SiteTexts::id('Where architecture');
    $other = SiteTexts::id('Put it to the jury.');

    Livewire::actingAs(User::factory()->admin()->create())->test('pages::admin.site-texts')
        ->set("texts.$id.en", '')
        ->set("texts.$id.fa", '   ')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet("texts.$id.en", 'Where architecture')
        ->assertSet("texts.$other.en", 'Put it to the jury.');

    expect(SiteTexts::overrides())->toBe(['en' => [], 'fa' => []]);
});

test('the admin puts back the original text', function () {
    SiteTexts::save(['en' => ['Where architecture' => 'Where ideas'], 'fa' => ['Where architecture' => 'ایده‌ها']]);
    $id = SiteTexts::id('Where architecture');

    Livewire::actingAs(User::factory()->admin()->create())->test('pages::admin.site-texts')
        ->assertSet("texts.$id.en", 'Where ideas')
        ->call('restore', $id)
        ->assertSet("texts.$id.en", 'Where architecture')
        ->assertSet("texts.$id.fa", SiteTexts::original('Where architecture', 'fa'));

    expect(SiteTexts::overrides())->toBe(['en' => [], 'fa' => []]);
    $this->withSession(['locale' => 'en'])->get(route('home'))->assertSee('Where architecture');
});

test('the admin changes the contact details', function () {
    $component = Livewire::actingAs(User::factory()->admin()->create())->test('pages::admin.site-texts')
        ->set('contact.email', 'not an email')
        ->call('save')
        ->assertHasErrors('contact.email');

    $component->set('contact.email', 'hello@example.com')
        ->set('contact.address_fa', 'رشت، خیابان گلسار')
        ->call('save')
        ->assertHasNoErrors();

    $this->withSession(['locale' => 'fa'])->get(route('contact'))
        ->assertSee('hello@example.com')
        ->assertSee('رشت، خیابان گلسار');
});
