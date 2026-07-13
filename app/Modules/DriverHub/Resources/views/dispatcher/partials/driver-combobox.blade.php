{{--
    Driver searchable combobox — Alpine.js, no extra deps.

    Params:
      $drivers         — Eloquent collection (id, usr_loginname, usr_fullname)
      $selectedDriverId — string|int|null — currently selected driver id
      $inputName       — form field name   (default: 'driver_id')
      $placeholder     — input placeholder (default: 'Ketik nama driver…')
      $wrapperClass    — extra classes on the root <div>
--}}
@php
    $inputName        = $inputName        ?? 'driver_id';
    $placeholder      = $placeholder      ?? 'Ketik nama driver…';
    $wrapperClass     = $wrapperClass     ?? '';
    $selectedDriverId = (string) ($selectedDriverId ?? '');

    $driverOptions = $drivers->map(fn ($d) => [
        'id'    => (string) $d->id,
        'label' => $d->display_name
                   . (($d->usr_fullname && $d->usr_fullname !== $d->usr_loginname)
                       ? " ({$d->usr_loginname})"
                       : ''),
    ])->values()->all();
@endphp

<div class="relative {{ $wrapperClass }}"
     x-data="{
         q: '',
         open: false,
         selectedId: {{ json_encode($selectedDriverId) }},
         all: {{ json_encode($driverOptions) }},
         get filtered() {
             const s = this.q.trim().toLowerCase();
             if (!s) return this.all.slice(0, 60);
             return this.all.filter(d => d.label.toLowerCase().includes(s)).slice(0, 60);
         },
         init() {
             if (this.selectedId) {
                 const found = this.all.find(d => d.id === this.selectedId);
                 if (found) this.q = found.label;
             }
         },
         pick(d) { this.selectedId = d.id; this.q = d.label; this.open = false; },
         clear()  { this.selectedId = ''; this.q = ''; this.$refs.txt.focus(); }
     }"
     @click.outside="open = false"
     @keydown.escape="open = false">

    <input type="hidden" name="{{ $inputName }}" :value="selectedId">

    <div class="relative">
        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-400"
             fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
        </svg>
        <input type="text"
               x-ref="txt"
               x-model="q"
               @focus="open = true"
               @input="open = true"
               @keydown.enter.prevent="if (filtered.length === 1) pick(filtered[0])"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               spellcheck="false"
               style="padding-left: 2.5rem;"
               class="w-full text-sm !pl-10 !pr-8 py-2 border border-ink-200 rounded-lg focus:ring-2 focus:ring-brand-400 outline-none bg-white">
        <button type="button"
                x-show="q"
                @click.prevent="clear()"
                tabindex="-1"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-ink-300 hover:text-rose-500 transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <div x-show="open && (filtered.length > 0)"
         x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 -translate-y-1 scale-[.98]"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         class="absolute z-[60] mt-1 w-full min-w-[220px] bg-white border border-ink-200 rounded-xl shadow-pop max-h-60 overflow-y-auto">

        <template x-for="d in filtered" :key="d.id">
            <button type="button"
                    @mousedown.prevent="pick(d)"
                    class="w-full text-left px-3 py-2 text-sm text-ink-700 hover:bg-brand-50 hover:text-brand-700 transition-colors first:rounded-t-xl last:rounded-b-xl"
                    :class="selectedId === d.id && 'bg-brand-50 text-brand-700 font-semibold'">
                <span x-text="d.label"></span>
            </button>
        </template>
    </div>
</div>
