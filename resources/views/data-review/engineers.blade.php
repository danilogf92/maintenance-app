<h2 class="my-4 text-lg font-semibold">
    Ingenieros de servicio</h2>
<p>{{ $engineerReview['count'] }} ingenieros recibidos · {{ $engineerReview['ticketsLinked'] }} tickets con ingeniero histórico ·
    {{ $engineerReview['servicesLinked'] }} servicios con ingeniero verificado.</p>
<p>{{ $engineerReview['withoutAssignment'] }} tickets no traen asignación. {{ count($engineerReview['pendingServices']) }} servicios siguen sin un
    vínculo verificable. No se asigna el responsable actual del ticket a una bitácora sin técnico registrado.</p>
@if ($engineerReview['pendingServices'])
    <details class="my-4">
        <summary>Servicios pendientes de identificar</summary>
        <ul>
            @foreach ($engineerReview['pendingServices'] as $record)
                <li><a href="{{ route('operations.services', ['record' => $record['id']]) }}">{{ $record['code'] }}</a></li>
            @endforeach
        </ul>
    </details>
@endif
@if ($engineerReview['pendingTickets'])
    <details class="my-4">
        <summary>Tickets con asignaciones pendientes</summary>
        <ul>
            @foreach ($engineerReview['pendingTickets'] as $record)
                <li><a href="{{ route('operations.tickets', ['record' => $record['id']]) }}">{{ $record['code'] }}</a></li>
            @endforeach
        </ul>
    </details>
@endif
<p>Falta la tabla de asignaciones FSE / Visitas para comprobar fechas, cambios de responsable y {{ $engineerReview['otherAssignments'] }} referencias
    que no están en los tickets recibidos. Estas referencias no crean visitas de calendario.</p>
<p>{{ $engineerReview['withoutEmail'] }} ingenieros no traen correo. No se crean correos, contraseñas ni permisos. Las cuentas de acceso se conservan
    y su vinculación se definirá explícitamente.</p>
