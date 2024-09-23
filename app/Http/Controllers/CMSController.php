<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Article;
use App\Models\FaqModel;

class CMSController extends Controller
{
    //
    public function get_page(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $data = Article::where(['id'=>$request->id])->get();
        if($data->count() > 0){
            $o_data = convert_all_elements_to_string($data->first()->toArray());
            $message = "data fethched successfully";
        }else{
            $message = "no data to show";
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }

    public function faq(REQUEST $request){
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $data = FaqModel::orderBy('title','asc')->get();
        if($data->count() > 0){
            $o_data['list'] = convert_all_elements_to_string($data->toArray());
            $message = "data fethched successfully";
        }else{
            $message = "no data to show";
        }
        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }
}
