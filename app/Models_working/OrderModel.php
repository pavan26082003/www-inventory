<?php
namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table = 'restaurant_orders';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'customer_id',
        'table_id',
        'items',
        'subtotal',
        'gst',
        'total',
        'status',
        'timestamp',
        'served_at'
    ];
}
