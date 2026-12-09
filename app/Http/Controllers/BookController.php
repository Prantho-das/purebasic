<?php

namespace App\Http\Controllers;

use App\Support\SafeUpload;
use App\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class BookController extends Controller
{
    public function __construct(){
    	$this->middleware('auth');
    }

    public function index(){
    	$book=Book::orderBy('id','desc')->get();
    	return view('admin.book.all',compact('book'));
    }

    public function create(){
    	return view('admin.book.add');
    }

    public function store(Request $request){
    	$this->validate($request, [
    		'title' => 'required|string|max:255',
    		'photo' => 'required|image|max:2048',
    	], $this->messages());
    	if ($blocked = $this->needsMigration()) return $blocked;

    	Book::create([
    		'title'  => trim($request->title),
    		'name'   => $this->savePhoto($request),
    		'status' => 1,
    	]);

    	session()->flash('success','value');
    	return redirect()->route('book.index');
    }

    public function view($id){
      $data=Book::where('id',$id)->first();
      return view('admin.book.view',compact('data'));
    }

    public function edit($id){
      $book = Book::findOrFail($id);
      $needsMigration = !Schema::hasColumn('books', 'title');
      return view('admin.book.edit', compact('book', 'needsMigration'));
    }

    public function update(Request $request, $id){
      $book = Book::findOrFail($id);
      $this->validate($request, [
        'title' => 'required|string|max:255',
        'photo' => 'nullable|image|max:2048',
      ], $this->messages());
      if ($blocked = $this->needsMigration()) return $blocked;

      $book->title = trim($request->title);
      if ($request->hasFile('photo')) {
        $old = $book->name;
        $book->name = $this->savePhoto($request);
        $this->deletePhoto($old);
      }
      $book->save();

      session()->flash('update','value');
      return redirect()->route('book.index');
    }

    public function delete($id){
      // The row goes to the activity log; the cover image file is kept (uploaded media is never removed here).
      $book = \DB::table('books')->where('id', $id)->first();
      abort_if(!$book, 404);
      \DB::table('books')->where('id', $id)->delete();
      \App\Services\Admin\ActivityLog::record('book.delete', 'books', (int) $id, (array) $book, null);
      return back()->with('success', 'Book "' . ($book->title ?: $book->name) . '" deleted. Its image file was kept.');
    }

    /** books.title comes from migration 2026_12_09_000002; without it, saving would be a 500 error. */
    private function needsMigration(){
      if (Schema::hasColumn('books', 'title')) return null;
      return back()->withInput()->withErrors([
        'title' => 'Book titles cannot be saved yet: the database needs updating. Please run "php artisan migrate" and try again.',
      ]);
    }

    private function savePhoto(Request $request){
      $image = $request->file('photo');
      $imageName = SafeUpload::image($image, 'uploads/book', 'lc_image', 'photo');
      return $imageName;
    }

    private function deletePhoto($name){
      $path = public_path('uploads/book/'.$name);
      if ($name && is_file($path)) {
        @unlink($path);
      }
    }

    private function messages(){
      return [
        'title.required' => 'Please enter the book title.',
        'title.max'      => 'The title can be at most 255 characters.',
        'photo.required' => 'Please choose a photo for the book.',
        'photo.image'    => 'The photo must be an image (JPG, PNG, GIF or WebP).',
        'photo.max'      => 'The photo must be smaller than 2 MB.',
      ];
    }

}
