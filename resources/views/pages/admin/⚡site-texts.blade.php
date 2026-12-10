<?php

use App\Support\SiteTexts;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Site texts')] class extends Component {
    /** @var array<string, array{en: string, fa: string}> The texts as visitors see them, by SiteTexts::id(). */
    public array $texts = [];

    /** @var array<string, string> Contact details for the Contact page. */
    public array $contact = [];

    public function mount(): void
    {
        $this->authorize('admin');

        $this->texts = $this->currentTexts();
        $this->contact = array_map(fn ($value) => (string) $value, SiteTexts::contact());
    }

    /**
     * @return array<string, array{label: string, help: ?string, keys: array<int, string>}>
     */
    #[Computed]
    public function pages(): array
    {
        return SiteTexts::pages();
    }

    /**
     * Every text's English key, by id.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function keys(): array
    {
        return collect($this->pages)
            ->flatMap(fn ($page) => $page['keys'])
            ->mapWithKeys(fn ($key) => [SiteTexts::id($key) => $key])
            ->all();
    }

    /**
     * Ids of the texts that differ from the original, as keys.
     *
     * @return array<string, true>
     */
    #[Computed]
    public function changed(): array
    {
        $overrides = SiteTexts::overrides();

        return collect($this->keys)
            ->filter(fn ($key) => isset($overrides['en'][$key]) || isset($overrides['fa'][$key]))
            ->map(fn () => true)
            ->all();
    }

    public function save(): void
    {
        $this->authorize('admin');

        $this->validate([
            'texts.*.en' => ['nullable', 'string', 'max:3000'],
            'texts.*.fa' => ['nullable', 'string', 'max:3000'],
            'contact.email' => ['nullable', 'email', 'max:190'],
            'contact.phone' => ['nullable', 'string', 'max:60'],
            'contact.address' => ['nullable', 'string', 'max:500'],
            'contact.address_fa' => ['nullable', 'string', 'max:500'],
            'contact.instagram' => ['nullable', 'string', 'max:60'],
        ], [], [
            'contact.email' => __('Email'),
        ]);

        $overrides = [];
        $errors = [];

        foreach ($this->keys as $id => $key) {
            foreach (['en', 'fa'] as $locale) {
                $text = trim((string) ($this->texts[$id][$locale] ?? ''));

                // Empty or unchanged: the original text stays.
                if ($text === '' || $text === SiteTexts::original($key, $locale)) {
                    continue;
                }

                $missing = array_filter(SiteTexts::placeholders($key), fn ($name) => ! str_contains($text, ':'.$name));

                if ($missing !== []) {
                    $errors["texts.{$id}.{$locale}"] = __('Keep :placeholders in this text: the website puts a value there.', [
                        'placeholders' => implode(' ', array_map(fn ($name) => ':'.$name, $missing)),
                    ]);

                    continue;
                }

                $overrides[$locale][$key] = $text;
            }
        }

        if ($errors !== []) {
            Flux::toast(variant: 'danger', text: __('Some texts need a fix before saving. They are marked in red.'));

            throw ValidationException::withMessages($errors);
        }

        SiteTexts::save($overrides);
        SiteTexts::saveContact($this->contact);

        $this->texts = $this->currentTexts();
        unset($this->changed);

        Flux::toast(variant: 'success', heading: __('Texts saved'), text: __('Visitors see the new texts now.'));
    }

    public function restore(string $id): void
    {
        $this->authorize('admin');

        $key = $this->keys[$id] ?? abort(404);

        $overrides = SiteTexts::overrides();
        unset($overrides['en'][$key], $overrides['fa'][$key]);
        SiteTexts::save($overrides);

        $this->texts[$id] = ['en' => $key, 'fa' => SiteTexts::original($key, 'fa')];
        $this->resetErrorBag(["texts.{$id}.en", "texts.{$id}.fa"]);
        unset($this->changed);

        Flux::toast(text: __('The original text is back on the website.'));
    }

    /**
     * @return array<string, array{en: string, fa: string}>
     */
    private function currentTexts(): array
    {
        $overrides = SiteTexts::overrides();

        return collect($this->keys)
            ->map(fn ($key) => [
                'en' => $overrides['en'][$key] ?? $key,
                'fa' => $overrides['fa'][$key] ?? SiteTexts::original($key, 'fa'),
            ])
            ->all();
    }
}; ?>

@php
    $field = 'block w-full rounded-lg border border-zinc-200 border-b-zinc-300/80 bg-white p-3 text-base text-zinc-700 shadow-xs field-sizing-content resize-y sm:text-sm dark:border-white/10 dark:bg-white/10 dark:text-zinc-300 data-invalid:border-red-500';
@endphp

<div class="space-y-6"
    x-data="{
        q: '',
        page: 'all',
        matches(el) {
            const q = this.q.trim().toLowerCase();
            return q === '' || el.dataset.search.includes(q);
        },
        anyMatch(el) {
            return [...el.querySelectorAll('[data-search]')].some((row) => this.matches(row));
        },
    }">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-3xl">
            <flux:heading size="xl" level="1">{{ __('Site texts') }}</flux:heading>
            <flux:subheading>{{ __('Change any text of the public website, in English and Farsi. Your changes go live when you save.') }}</flux:subheading>
        </div>
        <flux:button variant="ghost" icon="arrow-top-right-on-square" :href="route('home')" target="_blank">{{ __('View website') }}</flux:button>
    </div>

    <flux:callout icon="information-circle" color="zinc">
        <flux:callout.text>
            {{ __('Leave a field empty to use the original text. Keep words that start with a colon, such as :date — the website puts a value there. A text used in several places changes everywhere it appears.') }}
            {{ __('Competition titles, briefs and dates are changed in Admin → Competitions.') }}
        </flux:callout.text>
    </flux:callout>

    <div class="flex flex-wrap gap-3">
        <div class="min-w-64 flex-1">
            <flux:input type="search" icon="magnifying-glass" x-model="q" :placeholder="__('Find a text, in English or Farsi')" data-test="search" />
        </div>
        <div class="w-full sm:w-64">
            <flux:select x-model="page" :aria-label="__('Page')">
                <flux:select.option value="all">{{ __('All pages') }}</flux:select.option>
                @foreach ($this->pages as $pageId => $page)
                    <flux:select.option value="{{ $pageId }}">{{ __($page['label']) }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    @foreach ($this->pages as $pageId => $page)
        <section wire:key="page-{{ $pageId }}" data-page="{{ $pageId }}"
            x-show="(page === 'all' || page === @js($pageId)) && anyMatch($el)"
            class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-white/10 dark:bg-white/5"
            aria-labelledby="page-{{ $pageId }}">
            <header class="border-b border-zinc-200 bg-zinc-50 px-5 py-4 dark:border-white/10 dark:bg-white/5">
                <flux:heading size="lg" id="page-{{ $pageId }}">{{ __($page['label']) }}</flux:heading>
                @if ($page['help'])
                    <flux:text size="sm" class="mt-1">{{ __($page['help']) }}</flux:text>
                @endif
            </header>

            @if ($pageId === 'contact')
                <div class="space-y-4 border-b border-zinc-200 px-5 py-5 dark:border-white/10" data-search="{{ mb_strtolower(implode(' ', [__('Contact details'), ...array_values($contact)])) }}" x-show="matches($el)">
                    <div>
                        <flux:heading>{{ __('Contact details') }}</flux:heading>
                        <flux:text size="sm">{{ __('Shown on the Contact page. Leave a field empty to hide that line.') }}</flux:text>
                    </div>
                    <div class="grid gap-4 lg:grid-cols-2">
                        <flux:input wire:model="contact.email" type="email" dir="ltr" :label="__('Email')" data-test="contact-email" />
                        <flux:input wire:model="contact.phone" dir="ltr" :label="__('Phone')" />
                        <flux:textarea wire:model="contact.address" rows="2" dir="ltr" :label="__('Address (English)')" />
                        <flux:textarea wire:model="contact.address_fa" rows="2" dir="rtl" :label="__('Address (Farsi)')" />
                        <flux:input wire:model="contact.instagram" dir="ltr" :label="__('Instagram')" placeholder="@chareharch" />
                    </div>
                </div>
            @endif

            <div class="divide-y divide-zinc-200 dark:divide-white/10">
                @foreach ($page['keys'] as $key)
                    @php
                        $id = App\Support\SiteTexts::id($key);
                        $placeholders = App\Support\SiteTexts::placeholders($key);
                    @endphp
                    <div wire:key="text-{{ $id }}" class="grid gap-x-4 gap-y-2 px-5 py-4 lg:grid-cols-2"
                        data-search="{{ mb_strtolower($key.' '.$texts[$id]['en'].' '.$texts[$id]['fa']) }}" x-show="matches($el)">
                        <div>
                            <label for="text-{{ $id }}-en" class="mb-1 block text-xs font-medium text-zinc-500 dark:text-zinc-400">English</label>
                            <textarea id="text-{{ $id }}-en" wire:model="texts.{{ $id }}.en" rows="1" dir="ltr" lang="en" placeholder="{{ $key }}"
                                class="{{ $field }}" @error("texts.$id.en") data-invalid aria-invalid="true" @enderror data-test="text-{{ $id }}-en"></textarea>
                            @error("texts.$id.en") <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="text-{{ $id }}-fa" class="mb-1 block text-xs font-medium text-zinc-500 dark:text-zinc-400">فارسی</label>
                            <textarea id="text-{{ $id }}-fa" wire:model="texts.{{ $id }}.fa" rows="1" dir="rtl" lang="fa" placeholder="{{ App\Support\SiteTexts::original($key, 'fa') }}"
                                class="{{ $field }}" @error("texts.$id.fa") data-invalid aria-invalid="true" @enderror data-test="text-{{ $id }}-fa"></textarea>
                            @error("texts.$id.fa") <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        @if ($placeholders || isset($this->changed[$id]))
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 lg:col-span-2 dark:text-zinc-400">
                                @if ($placeholders)
                                    <span>{{ __('Keep') }} <span dir="ltr" class="font-mono">{{ implode(' ', array_map(fn ($name) => ':'.$name, $placeholders)) }}</span></span>
                                @endif
                                @if (isset($this->changed[$id]))
                                    <flux:badge size="sm" color="amber">{{ __('Changed') }}</flux:badge>
                                    <flux:button size="xs" variant="ghost" icon="arrow-uturn-left" wire:click="restore('{{ $id }}')" data-test="restore-{{ $id }}">{{ __('Back to the original') }}</flux:button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <p class="px-1 text-sm text-zinc-500 dark:text-zinc-400" style="display: none"
        x-show="! [...$root.querySelectorAll('section[data-page]')].some((s) => (page === 'all' || s.dataset.page === page) && anyMatch(s))">
        {{ __('No text matches your search.') }}
    </p>

    {{-- Save bar --}}
    <div class="sticky bottom-4 z-10 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white/95 px-5 py-3 shadow-lg backdrop-blur dark:border-white/10 dark:bg-zinc-800/95">
        <flux:text size="sm">
            <span wire:dirty>{{ __('You have unsaved changes.') }}</span>
            <span wire:dirty.remove>{{ trans_choice('{0} All texts are the original ones.|{1} 1 text is changed from the original.|[2,*] :count texts are changed from the original.', count($this->changed)) }}</span>
        </flux:text>
        <flux:button variant="primary" icon="check" wire:click="save" data-test="save-texts">{{ __('Save changes') }}</flux:button>
    </div>
</div>
