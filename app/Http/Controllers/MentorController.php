<?php

namespace App\Http\Controllers;

use App\Support\RichText;
use App\Support\SafeUpload;
use App\HomeSection;
use App\Mentor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MentorController extends Controller
{
	public function __construct()
	{
		$this->middleware('auth');
	}

	public function index()
	{
		$mentors = Mentor::ordered()->get();
		$usage = $this->usage();
		return view('admin.mentor.all', compact('mentors', 'usage'));
	}

	public function create()
	{
		return view('admin.mentor.add', ['data' => new Mentor()]);
	}

	public function store(Request $request)
	{
		$this->validate($request, $this->rules(true), $this->messages());
		$designation = $this->designation($request);

		$mentor = new Mentor();
		$mentor->name = $request->name;
		$mentor->designation = $designation;
		$mentor->image = $this->storeImage($request);
		$this->setSerial($mentor, $request);
		$mentor->save();

		return redirect('/admin/all/mentors')->with('success', 'Mentor "' . $mentor->name . '" added.');
	}

	/** The old read-only page is replaced by the edit form. */
	public function view($id)
	{
		return redirect('/admin/edit/mentor/' . $id);
	}

	public function edit($id)
	{
		$data = Mentor::findOrFail($id);
		$usedIn = $this->usage()[$data->id] ?? [];
		return view('admin.mentor.edit', compact('data', 'usedIn'));
	}

	public function update($id, Request $request)
	{
		$mentor = Mentor::findOrFail($id);
		$this->validate($request, $this->rules(false), $this->messages());
		$designation = $this->designation($request);

		$mentor->name = $request->name;
		$mentor->designation = $designation;
		if ($request->hasFile('image')) {
			$this->deleteImage($mentor->image);
			$mentor->image = $this->storeImage($request);
		}
		$this->setSerial($mentor, $request);
		$mentor->save();

		return redirect('/admin/all/mentors')->with('success', 'Mentor "' . $mentor->name . '" updated.');
	}

	public function delete($id)
	{
		$mentor = Mentor::findOrFail($id);

		// The homepage looks mentors up by id; deleting one that is still used would break it.
		$usedIn = $this->usage()[$mentor->id] ?? [];
		if ($usedIn) {
			return back()->with('error', '"' . $mentor->name . '" is still shown in the homepage section "' . implode('", "', $usedIn)
				. '". Remove them from that section first, then delete.');
		}

		$this->deleteImage($mentor->image);
		$mentor->delete();

		return back()->with('success', 'Mentor "' . $mentor->name . '" deleted.');
	}

	/**
	 * Saves the order typed in the list: serial[mentor id] => number, empty = no number.
	 * Only the serial column is written; "updated" dates are left alone.
	 */
	public function saveOrder(Request $request)
	{
		if (!Mentor::hasSerial()) {
			return back()->with('error', 'Run the latest database update (php artisan migrate) to set the mentor order.');
		}
		$this->validate($request, ['serial' => 'required|array', 'serial.*' => 'nullable|integer|min:1|max:9999'],
			['serial.*.integer' => 'Order numbers must be whole numbers.', 'serial.*.min' => 'Order numbers start at 1.', 'serial.*.max' => 'Order numbers go up to 9999.']);

		$current = DB::table('mentors')->pluck('serial', 'id');
		$changed = 0;
		foreach ($request->input('serial') as $id => $value) {
			$id = (int) $id;
			if (!$current->has($id)) {
				continue;
			}
			$new = ($value === null || $value === '') ? null : (int) $value;
			if ($current[$id] === null ? $new !== null : (int) $current[$id] !== $new) {
				DB::table('mentors')->where('id', $id)->update(['serial' => $new]);
				$changed++;
			}
		}
		return redirect('/admin/all/mentors')->with('success', $changed ? 'Mentor order saved.' : 'Nothing to change: the order was already like this.');
	}

	/** Cleaned rich text (see RichText::clean); fails validation when empty or too long for the column. */
	private function designation(Request $request)
	{
		$html = RichText::clean($request->input('designation'));
		$errors = null;
		if ($html === null) {
			$errors = 'Please write the designation.';
		} elseif (mb_strlen($html) > Mentor::designationMax()) {
			$errors = Mentor::designationMax() === 255
				? 'The designation is too long. Keep it short, or run the latest database update (php artisan migrate) to allow longer text.'
				: 'The designation is too long.';
		}
		if ($errors) {
			throw \Illuminate\Validation\ValidationException::withMessages(['designation' => $errors]);
		}
		return $html;
	}

	private function setSerial(Mentor $mentor, Request $request)
	{
		if (Mentor::hasSerial()) {
			$mentor->serial = $request->filled('serial') ? (int) $request->serial : null;
		}
	}

	/** mentor id => [titles of homepage sections that show this mentor] */
	private function usage()
	{
		$map = [];
		foreach (HomeSection::where('section_type', 'mentor')->get() as $section) {
			foreach ((array) $section->dynamic_data as $row) {
				// older rows stored the mentor id under "name"
				$id = $row['mentor_id'] ?? $row['name'] ?? null;
				if (!empty($id)) {
					$map[$id][] = $section->title;
				}
			}
		}
		return array_map('array_unique', $map);
	}

	private function rules($creating)
	{
		return [
			'name'        => 'required|string|max:255',
			'designation' => 'required|string|max:65000',
			'image'       => ($creating ? 'required' : 'nullable') . '|image|max:2048',
			'serial'      => 'nullable|integer|min:1|max:9999',
		];
	}

	private function messages()
	{
		return [
			'image.required' => 'Please choose a photo.',
			'image.image'    => 'The photo must be an image file (JPG, PNG, GIF or WEBP).',
			'image.max'      => 'The photo must be 2 MB or smaller.',
		];
	}

	private function storeImage(Request $request)
	{
		$image = $request->file('image');
		$name = SafeUpload::image($image, 'uploads/mentor', 'lc_image', 'image');
		return $name;
	}

	private function deleteImage($name)
	{
		$path = public_path('uploads/mentor/' . $name);
		if ($name && is_file($path)) {
			@unlink($path);
		}
	}
}
