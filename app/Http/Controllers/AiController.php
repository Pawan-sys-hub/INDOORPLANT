<?php

namespace App\Http\Controllers;

use App\Services\PlantAssistant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiController extends Controller
{
    public function __construct(private PlantAssistant $assistant)
    {
    }

    /** POST /ai/chat — chatbot widget */
    public function chat(Request $request)
    {
        $data = $request->validate([
            'message'           => 'required|string|max:1000',
            'history'           => 'nullable|array|max:20',
            'history.*.role'    => 'required_with:history|in:user,assistant',
            'history.*.content' => 'required_with:history|string|max:4000',
            'product'           => 'nullable|string|max:200',
        ]);

        return response()->json(
            $this->assistant->chat($data['message'], $data['history'] ?? [], $request->user(), $data['product'] ?? null)
        );
    }

    /** GET /plant-finder */
    public function finder()
    {
        return view('ai.finder', [
            'questions' => PlantAssistant::FINDER_QUESTIONS,
            'aiEnabled' => $this->assistant->aiEnabled(),
        ]);
    }

    /** POST /plant-finder */
    public function finderResults(Request $request)
    {
        $q = PlantAssistant::FINDER_QUESTIONS;
        $data = $request->validate([
            'light'  => ['required', Rule::in(array_keys($q['light'][1]))],
            'care'   => ['required', Rule::in(array_keys($q['care'][1]))],
            'space'  => ['required', Rule::in(array_keys($q['space'][1]))],
            'goal'   => ['required', Rule::in(array_keys($q['goal'][1]))],
            'pets'   => ['required', Rule::in(array_keys($q['pets'][1]))],
            'budget' => 'nullable|integer|min:0|max:100000',
        ]);

        return response()->json($this->assistant->findPlants($data, $request->user()));
    }

    /** GET /plant-doctor */
    public function doctor()
    {
        return view('ai.doctor', ['aiEnabled' => $this->assistant->aiEnabled()]);
    }

    /** POST /plant-doctor */
    public function diagnose(Request $request)
    {
        $data = $request->validate([
            'plant'    => 'nullable|string|max:100',
            'symptoms' => 'nullable|string|max:1500|required_without:photo',
            'photo'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $dataUrl = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $dataUrl = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
        }

        return response()->json($this->assistant->diagnose($data['plant'] ?? '', $data['symptoms'] ?? '', $dataUrl, $request->user()));
    }

    /** POST /admin/ai/description — admin product form helper */
    public function describe(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:150',
            'category'   => 'nullable|string|max:100',
            'light'      => 'nullable|string|max:100',
            'water'      => 'nullable|string|max:100',
            'difficulty' => 'nullable|string|max:100',
        ]);

        return response()->json($this->assistant->describeProduct($data, $request->user()));
    }
}
