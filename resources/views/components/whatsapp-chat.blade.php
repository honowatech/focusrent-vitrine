<div id="wa-chat" class="fixed bottom-4 right-4 z-40 flex flex-col items-end gap-3 sm:bottom-6 sm:right-6" data-base="{{ __('site.whatsapp_base') }}">
    <div id="wa-chat-panel" role="dialog" aria-modal="false" aria-labelledby="wa-chat-title" hidden
         class="w-[calc(100vw-2rem)] max-w-sm overflow-hidden rounded-2xl bg-[#ECE5DD] text-[#111B21] shadow-2xl ring-1 ring-black/10 origin-bottom-right">
        <div class="flex items-center gap-3 bg-[#075E54] px-4 py-3 text-white">
            <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white">
                <img src="{{ asset('images/logo.svg') }}" alt="" class="h-6 w-6" width="24" height="24">
                <span class="absolute bottom-0 right-0 h-3 w-3 rounded-full bg-[#25D366] ring-2 ring-[#075E54]"></span>
            </span>
            <div class="min-w-0 flex-1">
                <p id="wa-chat-title" class="font-semibold leading-tight">{{ __('site.chat.title') }}</p>
                <p class="text-xs text-white/80">{{ __('site.chat.status') }}</p>
            </div>
            <button type="button" id="wa-chat-close" class="rounded-full p-1.5 hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-white" aria-label="{{ __('site.chat.close') }}">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div class="px-4 py-5">
            <div class="relative max-w-[85%] rounded-lg rounded-tl-none bg-white px-3 py-2 text-sm shadow-sm">
                <p>{{ __('site.chat.greeting') }}</p>
                <p class="mt-1">{{ __('site.chat.question') }}</p>
            </div>
        </div>
        <form id="wa-chat-form" class="flex items-end gap-2 bg-[#F0F2F5] px-3 py-3">
            <label for="wa-chat-input" class="sr-only">{{ __('site.chat.placeholder') }}</label>
            <textarea id="wa-chat-input" rows="1" maxlength="1000"
                      class="max-h-28 min-h-10 flex-1 resize-none rounded-2xl border-0 bg-white px-4 py-2.5 text-sm text-[#111B21] placeholder:text-[#667781] focus:outline-2 focus:outline-[#25D366]"
                      placeholder="{{ __('site.chat.placeholder') }}">{{ __('site.chat.default_message') }}</textarea>
            <button type="submit" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#25D366] text-white hover:bg-[#1EBE5A] focus-visible:outline-2 focus-visible:outline-[#075E54]" aria-label="{{ __('site.chat.send') }}">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor" aria-hidden="true"><path d="M3.4 20.4 21 12 3.4 3.6 3.4 10.1 15 12 3.4 13.9z"/></svg>
            </button>
        </form>
    </div>

    <button type="button" id="wa-chat-toggle" aria-controls="wa-chat-panel" aria-expanded="false"
            class="group flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg shadow-black/30 transition hover:scale-105 hover:bg-[#1EBE5A] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
            aria-label="{{ __('site.chat.open') }}">
        <x-icon name="whatsapp" class="text-[1.875rem]" />
    </button>
</div>
