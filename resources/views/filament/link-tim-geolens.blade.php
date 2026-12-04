<div style="margin-top: .5rem" x-data="{ disalin: false }">
    <div style="font-weight: 600">Link tim (tetap, tanpa batas waktu)</div>
    <div style="display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin-top: .25rem">
        <x-filament::input.wrapper style="flex: 1; min-width: 16rem; max-width: 34rem">
            <x-filament::input type="text" readonly :value="$link->url" x-ref="link" x-on:focus="$el.select()" />
        </x-filament::input.wrapper>
        <x-filament::button icon="heroicon-o-clipboard"
            x-on:click="window.navigator.clipboard.writeText($refs.link.value); disalin = true; setTimeout(() => disalin = false, 2000)">
            <span x-text="disalin ? 'Tersalin' : 'Salin'">Salin</span>
        </x-filament::button>
    </div>
    <div style="font-size: .8rem; margin-top: .25rem; opacity: .7">Dibuka {{ $link->jumlah_dibuka }} kali. Hanya untuk anggota tim.</div>
</div>
