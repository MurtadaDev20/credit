<span class="flex h-full items-center gap-3">
    <x-platform-logo class="h-full w-auto rounded-xl ring-1 ring-white/30" />
    <span class="text-xl font-bold leading-none">{{ app(\App\Services\SettingService::class)->platformName() }}</span>
</span>
