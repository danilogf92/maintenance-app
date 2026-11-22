<x-filament-panels::page>
    <div class="admin-home">
        <section class="admin-welcome" aria-labelledby="admin-welcome-title">
            <div class="admin-welcome-copy">
                <span class="admin-eyebrow">TU CENTRO DE CONTROL</span>
                <h1 id="admin-welcome-title">Hola, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}<span>.</span></h1>
                <p>Todo listo para organizar tu plataforma.</p>
                <a class="admin-workspace-link" href="{{ url('/dashboard') }}">Ir a la aplicación <x-filament::icon icon="heroicon-o-arrow-up-right" /></a>
            </div>
            <div class="admin-welcome-art" aria-hidden="true">
                <div class="admin-art-ring"></div><div class="admin-art-orbit"></div>
                <div class="admin-art-tile"><x-filament::icon icon="heroicon-o-squares-2x2" /></div>
                <span class="admin-art-dot"></span><span class="admin-art-dot admin-art-dot-small"></span>
            </div>
        </section>

        @if(count($metrics))
            <section class="admin-stats" aria-label="Resumen de la plataforma">
                @foreach($metrics as $metric)
                    <article class="admin-stat">
                        <div class="admin-stat-top"><span>{{ $metric['label'] }}</span><x-filament::icon :icon="$metric['icon']" /></div>
                        <strong>{{ number_format($metric['value'], 0, ',', '.') }}</strong>
                        <small>{{ $metric['detail'] }}</small>
                    </article>
                @endforeach
            </section>
        @endif

        <section aria-labelledby="admin-shortcuts-title">
            <div class="admin-section-heading"><div><span class="admin-eyebrow">ACCESOS DIRECTOS</span><h2 id="admin-shortcuts-title">¿Qué quieres gestionar?</h2></div><span class="admin-section-note">Tu plataforma, en un solo lugar</span></div>
            <div class="admin-shortcuts">
                @forelse($cards as $card)
                    <a class="admin-shortcut" href="{{ $card['url'] }}">
                        <span class="admin-shortcut-icon admin-tone-{{ $card['tone'] }}"><x-filament::icon :icon="$card['icon']" /></span>
                        <span class="admin-shortcut-copy"><strong>{{ $card['title'] }}</strong><span>{{ $card['description'] }}</span></span>
                        <x-filament::icon class="admin-shortcut-arrow" icon="heroicon-o-arrow-up-right" />
                    </a>
                @empty
                    <p class="admin-empty">Tu cuenta no tiene secciones administrativas asignadas. Solicita acceso a tu administrador.</p>
                @endforelse
            </div>
        </section>

        @if(auth()->user()->hasRole('SuperAdmin'))
            @php
                $status = $latestOperation?->status;
                $state = match($status) {
                    'queued' => 'En cola', 'processing' => 'En proceso', 'completed' => 'Completada',
                    'completed_with_observations' => 'Con observaciones', 'failed' => 'Requiere revisión', default => 'Sin operaciones',
                };
                $operation = ['import' => 'Importación de datos', 'erase' => 'Borrado de datos', 'seed' => 'Datos de ejemplo', 'seed_apply' => 'Aplicación de datos de ejemplo'][$latestOperation?->operation] ?? 'Gestión de datos';
            @endphp
            <section class="admin-last-operation" aria-labelledby="admin-operation-title">
                <span class="admin-shortcut-icon admin-tone-mint"><x-filament::icon icon="heroicon-o-arrow-path" /></span>
                <div><span class="admin-eyebrow">ÚLTIMA OPERACIÓN</span><h2 id="admin-operation-title">{{ $operation }}</h2><p>{{ $latestOperation ? $latestOperation->created_at->format('d/m/Y · H:i') : 'Aquí aparecerá el resultado de tu próxima operación.' }}</p></div>
                <span class="admin-status" data-state="{{ $status ?? 'empty' }}">{{ $state }}</span>
                @if(\App\Modules\DataManagement\UI\DataManagementPage::canAccess())
                    <a href="{{ \App\Modules\DataManagement\UI\DataManagementPage::getUrl(panel: 'admin') }}" class="admin-text-link">Ver resultados <x-filament::icon icon="heroicon-o-arrow-right" /></a>
                @endif
            </section>
        @endif
        <footer class="admin-home-footer"><span>Administración de {{ \App\Models\BrandSetting::displayName() }}</span><span>v{{ trim(file_get_contents(base_path('VERSION'))) }}</span></footer>
    </div>
</x-filament-panels::page>
