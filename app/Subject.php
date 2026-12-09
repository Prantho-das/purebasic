<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    // Subjects are stored in the categories table (the admin's Subjects page edits it); there is no subjects table.
    protected $table = 'categories';

    public function modeltest(){
      return $this->hasMany('App\Modeltest','subject','id');
    }
}
