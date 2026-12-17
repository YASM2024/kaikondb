<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

//use App\Scopes\ScopeSoftDelete;

class RoleUser extends Model
{    
    protected $table = 'role_user';
    protected $guarded = ['id',];

}
