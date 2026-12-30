<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The question form's input (admin.question.form), checked the same way wherever a question is saved:
 * exam questions (ModeltestController) and practice exam questions (Admin\PracticeExamController).
 *
 * MCQ (is_multi 1): each option is true or false. SBA (is_multi 0): exactly one best answer.
 * Blank option rows are dropped; a saved option can't be dropped once students have answered.
 */
class QuestionInput
{
    /**
     * @param int[] $existingIds  ids of the question's saved options (only these may be kept by id)
     * @param bool  $taken        students have answered: saved options can't be removed
     * @return array [question columns, options [[id, text, correct], ...]]
     */
    public static function parse(Request $request, array $existingIds, $taken)
    {
        validator($request->all(), [
            'name'            => 'required|string|max:20000',
            'detailss'        => 'nullable|string|max:20000',
            'solve_link'      => 'nullable|string|max:255',
            'option'          => 'required|array',
            'option.*.text'   => 'nullable|string|max:255',
            'option.*.html'   => 'nullable|string|max:5000',
        ], ['name.required' => 'Please enter the question.', 'option.*.text.max' => 'An option can be at most 255 characters.',
            'option.*.html.max' => 'This option is too long.'])->validate();

        $multi = $request->input('is_multi') ? 1 : 0;
        $existingIds = array_map('intval', $existingIds);
        $opts = [];
        $errors = [];
        foreach ((array) $request->input('option') as $k => $row) {
            // The option editor sends HTML (bold, italic, underline…); kept as plain text with those tags only
            $text = array_key_exists('html', (array) $row) ? RichText::cleanOption($row['html']) : trim((string) ($row['text'] ?? ''));
            if (mb_strlen(RichText::optionPlain($text)) > 255) {
                $errors['option.' . $k . '.text'] = 'An option can be at most 255 characters.';
            } elseif (strlen($text) > 1000) {
                $errors['option.' . $k . '.text'] = 'This option has too much formatting. Bold fewer separate words.';
            }
            $oid = isset($row['id']) && in_array((int) $row['id'], $existingIds, true) ? (int) $row['id'] : null;
            if ($text === '') {
                if ($oid && $taken) {
                    $errors['option.' . $k . '.text'] = 'Students have answered this exam, so a saved option can\'t be removed. Reword it instead.';
                }
                continue;
            }
            $opts[] = ['id' => $oid, 'text' => $text, 'correct' => empty($row['correct']) ? 0 : 1];
        }
        if (count($opts) < 2) {
            $errors['option'] = 'Enter at least two options.';
        } elseif (!$multi && collect($opts)->sum('correct') !== 1) {
            $errors['option'] = 'A single-best-answer question needs exactly one correct option.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        $text = function ($f) use ($request) { $v = trim((string) $request->input($f)); return $v === '' ? null : $v; };
        // Shown unescaped to students, so only clean HTML is stored (App\Support\RichText)
        $question = RichText::clean($request->input('name'));
        $details = RichText::clean($request->input('detailss'));
        if ($question === null) {
            throw ValidationException::withMessages(['name' => 'Please enter the question.']);
        }
        if (strlen((string) $details) > 65535) {   // the column's size in bytes
            throw ValidationException::withMessages(['detailss' => 'The explanation is too long.']);
        }
        return [[
            'question'   => $question,
            'detailss'   => $details,
            'solve_link' => $text('solve_link'),
            'is_multi'   => $multi,
        ], $opts];
    }
}
