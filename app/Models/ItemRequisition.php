<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemRequisition extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['lines'=>'array', 'original_request'=>'array', 'revisions'=>'array', 'fulfillment'=>'array', 'handled_at'=>'datetime'];
    }
    public function requester() { return $this->belongsTo(User::class, 'user_id'); }
    public function handler() { return $this->belongsTo(User::class, 'handled_by'); }
    public function establishment() { return $this->belongsTo(Establishment::class, 'destination_establishment_id'); }
    public function sector() { return $this->belongsTo(Sector::class, 'destination_sector_id'); }
}
