<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Pdf_proxy extends Controller
{
    public function view($filename = null)
    {
        if (!$filename) {
            return redirect()->back();
        }

        $remoteUrl = "https://efactor.tech/files/docu/" . urlencode($filename);

        // Set content type for PDF
        header("Content-Type: application/pdf");

        // Read and output the remote PDF file
        readfile($remoteUrl);
        exit;
    }
}
