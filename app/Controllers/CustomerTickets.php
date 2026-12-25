<?php

namespace App\Controllers;

class CustomerTickets extends Security_Controller
{

    public function __construct()
    {
        parent::__construct();
    }


    public function index()
    {

        $data = [
            "tickets" => [
                [
                    "id" => 1001,
                    "title" => "Login issue",
                    "customer" => "ABC Industries",
                    "priority" => "High",
                    "status" => "Open"
                ],
                [
                    "id" => 1002,
                    "title" => "Invoice problem",
                    "customer" => "XYZ Pvt Ltd",
                    "priority" => "Medium",
                    "status" => "Pending"
                ],
                [
                    "id" => 1003,
                    "title" => "Feature request",
                    "customer" => "Karat Infinity",
                    "priority" => "Low",
                    "status" => "Closed"
                ]
            ]
        ];


        return view("customer_tickets/index", $data);

    }


    public function view($id)
    {

        return view("customer_tickets/view", [
            "ticket_id" => $id
        ]);

    }

}
