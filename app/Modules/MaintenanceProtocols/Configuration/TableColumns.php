<?php
namespace App\Modules\MaintenanceProtocols\Configuration;
class TableColumns
{
    public static function width(string $column): string
    {
        return ['name'=>'24%', 'code'=>'17%', 'version'=>'7%', 'type'=>'9%',
            'model_info'=>'21%', 'status_label'=>'10%', 'steps_count'=>'6%', 'files_count'=>'6%'][$column] ?? 'auto';
    }

    public static function definitions(): array
    {
        $columns=[];foreach (Columns::columns() as $key=>$label) {
            $columns[$key]=['filterable'=>true,'sortable'=>true,'groupable'=>in_array($key,['type','model_info','status_label']),'field'=>$key,'kind'=>in_array($key,['steps_count','files_count']) ? 'number' : 'text'];
        }return $columns;
    }
}
