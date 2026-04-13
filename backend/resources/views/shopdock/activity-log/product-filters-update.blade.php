<div class="grid gap-1">
    <span>{{ __('shopdock.activity_log.product_filters.updated') }}</span>

    @if (filled($added))
        <div class="flex items-center gap-2">
            <span class="text-xs font-normal">
                {{ __('shopdock.activity_log.common.added') }}
            </span>

            <div class="flex flex-wrap gap-1">
                @foreach ($added as $item)
                    <x-filament::badge :color="\Filament\Support\Colors\Color::Green" size="sm">
                        {{ $item }}
                    </x-filament::badge>
                @endforeach
            </div>
        </div>
    @endif

    @if (filled($removed))
        <div class="flex items-center gap-2">
            <span class="text-xs font-normal">
                {{ __('shopdock.activity_log.common.removed') }}
            </span>

            <div class="flex flex-wrap gap-1">
                @foreach ($removed as $item)
                    <x-filament::badge :color="\Filament\Support\Colors\Color::Red" size="sm">
                        {{ $item }}
                    </x-filament::badge>
                @endforeach
            </div>
        </div>
    @endif
</div>
