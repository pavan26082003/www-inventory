<?php
namespace App\Controllers;

use App\Models\OrderModel;
use CodeIgniter\API\ResponseTrait;

class OrderController extends BaseController
{
    use ResponseTrait;

    // ✅ Save order from frontend
    // public function save()
    // {
    //     $data = $this->request->getJSON(true);
    //     if (!$data) {
    //         return $this->fail('Invalid data');
    //     }

    //     $orderModel = new OrderModel();
    //     $orderData = [
    //         'customer_id' => $data['customerId'],
    //         'table_id'    => $data['tableId'],
    //         'items'       => json_encode($data['items']),
    //         'subtotal'    => $data['subtotal'],
    //         'gst'         => $data['gst'],
    //         'total'       => $data['total'],
    //         'status'      => $data['status'] ?? 'Preparing',
    //         'timestamp'   => date('Y-m-d H:i:s'),
    //         'served_at'   => null
    //     ];

    //     if ($orderModel->insert($orderData)) {
    //         return $this->respond(['message' => '✅ Order saved successfully']);
    //     }

    //     return $this->fail('❌ Failed to save order');
    // }
public function save()
{
    $data = $this->request->getJSON(true);

    if (!$data) {
        return $this->fail('Invalid data received');
    }

    $orderModel = new OrderModel();

    $orderData = [
        'customer_id' => $data['customerId'],
        'table_id'    => $data['tableId'],
        'items'       => json_encode($data['items']),
        'subtotal'    => $data['subtotal'],
        'gst'         => $data['gst'],
        'total'       => $data['total'],
        'status'      => $data['status'] ?? 'Preparing',
        'timestamp'   => date('Y-m-d H:i:s')
    ];

    $insertId = $orderModel->insert($orderData);

    return $this->respond([
        'message' => '✅ Order saved successfully',
        'order_id' => $insertId
    ]);
}

    // ✅ Get all orders
    public function getOrders()
    {
        $orderModel = new OrderModel();
        $orders = $orderModel->orderBy('timestamp', 'DESC')->findAll();
        return $this->respond($orders);
    }

    // ✅ Update status of an order
//     public function updateStatus($id)
//     {
//         $data = $this->request->getJSON(true);
//         if (!isset($data['status'])) {
//             return $this->fail('Status not provided');
//         }

//         $orderModel = new OrderModel();
//         $updateData = [
//             'status' => $data['status']
//         ];

//         if ($data['status'] === "Served") {
//             $updateData['served_at'] = date('Y-m-d H:i:s');
//         }

//         if ($orderModel->update($id, $updateData)) {
//             return $this->respond(['message' => '✅ Status updated successfully']);
//         }

//         return $this->fail('❌ Failed to update status');
//     }
// }
public function updateStatus($id)
{
    $data = $this->request->getJSON(true);
    if (!$data || !isset($data['status'])) {
        return $this->fail('Invalid status');
    }

    $orderModel = new OrderModel();
    $order = $orderModel->find($id);

    if (!$order) {
        return $this->failNotFound('Order not found');
    }

    $updateData = ['status' => $data['status']];
    if ($data['status'] === 'Served') {
        $updateData['served_at'] = date('Y-m-d H:i:s');
    }

    $orderModel->update($id, $updateData);

    // 🔴 Force kitchen screens to get latest data on next SSE cycle
    file_put_contents(WRITEPATH . 'cache/order_update_flag.txt', time());

    return $this->respond(['message' => 'Status updated successfully']);
}
public function streamOrderStatus($id)
{
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');

    $orderModel = new OrderModel();
    $lastStatus = "";

    while (true) {
        $order = $orderModel->find($id);
        if ($order && $order['status'] !== $lastStatus) {
            echo "data: " . json_encode($order) . "\n\n";
            ob_flush();
            flush();
            $lastStatus = $order['status'];
        }
        sleep(1);
    }
}


public function streamOrders()
{
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');

    $orderModel = new OrderModel();
    $lastUpdateTime = 0;

    while (true) {
        clearstatcache();
        $flagFile = WRITEPATH . 'cache/order_update_flag.txt';
        $flagTime = file_exists($flagFile) ? filemtime($flagFile) : 0;

        if ($flagTime > $lastUpdateTime) {
            $orders = $orderModel->orderBy('timestamp', 'DESC')->findAll();
            echo "data: " . json_encode($orders) . "\n\n";
            ob_flush();
            flush();
            $lastUpdateTime = $flagTime;
        }
        sleep(1);
    }
}
}