<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserPassword extends Model
{

 use  HasFactory ; 
 

protected $fillable = [
    'name',
    'logo',
    'url',
    'email_username_phone',
    'password',
    'user_id',
];
    //
}
