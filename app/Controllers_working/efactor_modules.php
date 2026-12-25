<?php

public function to_index()
{
    session_start();
    $user_id = $_SESSION['user_id']; 
       
    return view('efactor_modules/index', [
        'user_id' => $user_id,  
    ]); 
}


?>
