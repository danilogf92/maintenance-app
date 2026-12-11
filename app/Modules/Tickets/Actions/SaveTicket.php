<?php

namespace App\Modules\Tickets\Actions;

use App\Modules\Tickets\Models\Ticket;
use App\Modules\Workflow\Actions\SaveRecord;

class SaveTicket
{
    public function execute(array $data, ?int $id = null): Ticket
    {
        if (array_key_exists('due_at', $data) && blank($data['due_at'])) {
            $data['due_at'] = null;
        }

        return app(SaveRecord::class)->execute('tickets', $data, $id);
    }
}
