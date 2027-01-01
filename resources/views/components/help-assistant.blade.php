@props(['hasBottomNav' => true])
@unless (auth()->user()?->role === 'admin')
    <div x-data="helpAssistant(@js(route('help-assistant')))" data-help-assistant>
        <button type="button" x-cloak aria-haspopup="dialog" @click="open()" class="fixed right-4 z-30 flex h-12 items-center gap-2 rounded-full border-2 border-white bg-brand px-3 text-sm font-semibold text-white shadow-lg transition hover:bg-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-offset-2 sm:bottom-5 sm:right-5 sm:px-4 {{ $hasBottomNav ? 'bottom-20' : 'bottom-4' }}">
            <x-icon name="help" class="h-6 w-6" />
            <span class="max-sm:sr-only">{{ __('Need help?') }}</span>
        </button>

        <dialog x-ref="helpWindow" aria-labelledby="help-assistant-heading" @click.self="$el.close()" class="bottom-sheet fixed inset-0 m-0 h-dvh max-h-none w-screen max-w-none bg-transparent p-0 text-ink backdrop:bg-ink/55 sm:backdrop:bg-ink/20">
            <section class="absolute inset-x-0 bottom-0 flex h-[85dvh] flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:inset-x-auto sm:bottom-5 sm:right-5 sm:h-[38rem] sm:max-h-[calc(100dvh-2.5rem)] sm:w-[25rem] sm:rounded-2xl">
                <div class="flex shrink-0 items-center gap-3 bg-brand px-4 py-3 text-white">
                    <x-icon name="help" class="h-6 w-6 text-gold-light" />
                    <h2 id="help-assistant-heading" class="min-w-0 flex-1 font-bold">{{ __('Tahanap helper') }}</h2>
                    <button type="button" aria-label="{{ __('Close') }}" @click="$refs.helpWindow.close()" class="-me-2 grid h-11 w-11 place-items-center rounded-xl hover:bg-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-icon name="close" /></button>
                </div>

                <div x-ref="conversation" class="relative min-h-0 flex-1 overflow-y-auto overscroll-contain bg-cream p-4">
                    <p x-show="isLoading" role="status" class="text-sm text-muted">{{ __('Loading…') }}</p>
                    <div x-show="hasFailed" x-cloak role="alert" class="rounded-2xl border border-warn-line bg-warn-soft p-4 text-sm leading-6 text-warn">
                        <p>{{ __('The helper could not be loaded. Check your internet connection and try again.') }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            <button type="button" @click="load()" class="btn btn-main btn-small">{{ __('Try again') }}</button>
                            <a href="{{ route('contact') }}" class="link">{{ __('Contact us') }}</a>
                        </div>
                    </div>

                    <div role="log" aria-label="{{ __('Conversation') }}" class="flex flex-col gap-3">
                        <template x-for="message in messages" :key="message.id">
                            <div :data-own-message="message.isMine" class="flex" :class="message.isMine && 'justify-end'">
                                <div class="max-w-[88%] rounded-2xl px-4 py-3 text-sm leading-6" :class="message.isMine ? 'bg-brand text-white' : 'border border-line bg-white text-body'">
                                    <p class="break-words" x-text="message.text"></p>
                                    <template x-if="message.link">
                                        <a :href="message.link.url" class="btn btn-main btn-small mt-3" x-text="message.link.label"></a>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div x-show="help !== null" x-cloak class="mt-4">
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(choice, index) in choices" :key="`${screen}-${step}-${index}`">
                                <button type="button" data-choice @click="choice.choose()" :aria-pressed="currentStep?.isMultiple ? choice.isSelected.toString() : null" class="min-h-11 max-w-full rounded-2xl border px-4 py-2 text-start text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold" :class="choice.isSelected ? 'border-brand bg-brand text-white' : 'border-field bg-white text-brand hover:border-brand'" x-text="choice.label"></button>
                            </template>
                        </div>
                        <template x-if="currentStep?.isMultiple">
                            <button type="button" @click="continueFinder()" class="btn btn-main mt-4 w-full" x-text="selected.length > 0 ? help.text.next : help.text.skip"></button>
                        </template>
                        <div x-show="past.length > 0" class="mt-4 flex gap-5">
                            <button type="button" @click="back()" class="link py-2">{{ __('Back') }}</button>
                            <button type="button" @click="restart()" class="link py-2">{{ __('Start over') }}</button>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="send()" class="shrink-0 border-t border-line bg-white p-3">
                    <div class="flex gap-2">
                        <label for="help-assistant-question" class="sr-only">{{ __('Type your question') }}</label>
                        <input id="help-assistant-question" x-ref="question" x-model="typed" type="text" maxlength="200" autocomplete="off" enterkeyhint="send" :disabled="help === null" placeholder="{{ __('Type your question') }}" class="min-w-0 flex-1 rounded-xl border-field text-sm text-ink placeholder:text-faint focus:border-brand focus:ring-brand">
                        <button type="submit" :disabled="help === null" aria-label="{{ __('Send') }}" class="btn btn-main px-4"><x-icon name="arrow-right" /></button>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ __('Your questions are not saved.') }}</p>
                </form>
            </section>
        </dialog>
    </div>
@endunless
