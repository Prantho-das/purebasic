<?php

namespace App\Http\Controllers;

use App\Support\SafeUpload;
use App\Book;
use App\Services\Admin\ActivityLog;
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
      $book = new Book(['status' => 1]);
      $needsMigration = !Schema::hasColumn('books', 'title');
      return view('admin.book.form', compact('book', 'needsMigration'));
    }

    public function store(Request $request){
    	$this->validate($request, [
    		'title' => 'required|string|max:255',
    		'photo' => 'required|file|max:2048',
    	], $this->messages());
    	if ($blocked = $this->needsMigration()) return $blocked;

    	$book = new Book();
    	$book->forceFill(['title' => trim($request->title), 'name' => $this->savePhoto($request), 'status' => 1])->save();
    	ActivityLog::record('book.create', 'books', $book->id, null, ['title' => $book->title, 'name' => $book->name]);

    	return redirect()->route('book.edit', $book->id)->with('success', 'Book added.');
    }

    /** The old read-only page; the form shows the same. */
    public function view($id){
      Book::findOrFail($id);
      return redirect()->route('book.edit', $id);
    }

    public function edit($id){
      $book = Book::findOrFail($id);
      $needsMigration = !Schema::hasColumn('books', 'title');
      return view('admin.book.form', compact('book', 'needsMigration'));
    }

    public function update(Request $request, $id){
      $book = Book::findOrFail($id);
      $this->validate($request, [
        'title' => 'required|string|max:255',
        'photo' => 'nullable|file|max:2048',
      ], $this->messages());
      if ($blocked = $this->needsMigration()) return $blocked;

      $before = $after = [];
      $title = trim($request->title);
      if ($title !== (string) $book->title) {
        $before['title'] = $book->title;
        $after['title'] = $book->title = $title;
      }
      if ($request->hasFile('photo')) {
        // The old cover file is kept on disk.
        $before['name'] = $book->name;
        $after['name'] = $book->name = $this->savePhoto($request);
      }
      if (!$after) {
        return redirect()->route('book.edit', $id)->with('success', 'Nothing changed.');
      }
      $book->save();
      ActivityLog::record('book.update', 'books', (int) $id, $before, $after);

      return redirect()->route('book.edit', $id)->with('success', 'Saved.');
    }

    public function delete($id){
      // The row goes to the activity log; the cover image file is kept (uploaded media is never removed here).
      $book = \DB::table('books')->where('id', $id)->first();
      abort_if(!$book, 404);
      \DB::table('books')->where('id', $id)->delete();
      \App\Services\Admin\ActivityLog::record('book.delete', 'books', (int) $id, (array) $book, null);
      return redirect()->route('book.index')->with('success', 'Book "' . ($book->title ?: $book->name) . '" deleted. Its image file was kept.');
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

    private function messages(){
      return [
        'title.required' => 'Please enter the book title.',
        'title.max'      => 'The title can be at most 255 characters.',
        'photo.required' => 'Please choose a photo for the book.',
                'photo.max'      => 'The photo must be smaller than 2 MB.',
      ];
    }

}
