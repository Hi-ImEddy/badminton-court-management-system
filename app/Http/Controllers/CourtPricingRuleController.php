<?php

namespace App\Http\Controllers;

use App\Http\Resources\PricingRuleResource;
use App\Models\Court;
use App\Models\PricingRule;
use Illuminate\Http\Request;

class CourtPricingRuleController extends Controller
{
    public function index(Court $court)
    {
        $this->authorize('view', $court);
        $rules = $court->pricingRules()->orderByDesc('priority')->orderBy('start_time')->get();
        return PricingRuleResource::collection($rules);
    }

    public function store(Request $request, Court $court)
    {
        $this->authorize('update', $court);
        $data = $this->validateData($request);
        $rule = $court->pricingRules()->create(array_merge($data, [
            'sport_type' => $court->sport_type,
        ]));
        return new PricingRuleResource($rule);
    }

    public function update(Request $request, Court $court, PricingRule $pricingRule)
    {
        $this->authorize('update', $court);
        abort_unless($pricingRule->court_id === $court->id, 404);
        $data = $this->validateData($request);
        $pricingRule->update(array_merge($data, [
            'sport_type' => $court->sport_type,
        ]));
        return new PricingRuleResource($pricingRule);
    }

    public function destroy(Court $court, PricingRule $pricingRule)
    {
        $this->authorize('update', $court);
        abort_unless($pricingRule->court_id === $court->id, 404);
        $pricingRule->delete();
        return response()->noContent();
    }

    public function copy(Request $request, Court $court)
    {
        $this->authorize('update', $court);
        $data = $request->validate([
            'source_court_id' => ['required', 'integer', 'different:court.id'],
            'mode' => ['required', 'in:replace,append'],
        ], [
            'source_court_id.required' => 'Vui lòng chọn sân nguồn.',
            'mode.required' => 'Vui lòng chọn chế độ sao chép.',
        ]);
        if ($data['mode'] === 'replace') {
            $court->pricingRules()->delete();
        }
        $sourceRules = PricingRule::where('court_id', $data['source_court_id'])->get();
        foreach ($sourceRules as $row) {
            $court->pricingRules()->create([
                'days_of_week' => $row->days_of_week,
                'start_time' => $row->start_time,
                'end_time' => $row->end_time,
                'price_per_hour' => $row->price_per_hour,
                'priority' => $row->priority,
                'name' => $row->name,
                'sport_type' => $court->sport_type,
            ]);
        }
        $rules = $court->pricingRules()->orderByDesc('priority')->orderBy('start_time')->get();
        return PricingRuleResource::collection($rules);
    }

    protected function validateData(Request $request): array
    {
        return $request->validate([
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'price_per_hour' => ['required', 'numeric', 'min:0'],
            'priority' => ['nullable', 'integer'],
            'name' => ['nullable', 'string', 'max:100'],
        ], [
            'days_of_week.required' => 'Vui lòng chọn ít nhất một thứ.',
            'days_of_week.min' => 'Vui lòng chọn ít nhất một thứ.',
            'start_time.required' => 'Vui lòng chọn giờ bắt đầu.',
            'end_time.required' => 'Vui lòng chọn giờ kết thúc.',
            'price_per_hour.required' => 'Vui lòng nhập giá tiền.',
            'price_per_hour.numeric' => 'Giá tiền phải là số.',
            'price_per_hour.min' => 'Giá tiền không được nhỏ hơn 0.',
        ]);
    }
}
