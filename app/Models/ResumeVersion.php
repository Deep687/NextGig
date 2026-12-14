<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResumeVersion extends Model
{
    protected $fillable = ['name', 'path', 'content'];
    protected $hidden = ['path', 'content', 'jobseeker_id'];
}
