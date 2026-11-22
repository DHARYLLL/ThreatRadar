<?php

namespace App\Http\Controllers\Threats;

use App\Http\Controllers\Controller;
use App\Models\RiskAssessment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RiskAssessmentsController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'finding_id' => ['required', 'integer', 'exists:threat_findings,id'],
            'finding_asset_id' => ['nullable', 'integer', 'exists:finding_assets,id'],
            'likelihood' => ['required', 'integer', 'between:1,5'],
            'impact' => ['required', 'integer', 'between:1,5'],
            'asset_criticality' => ['required', 'integer', 'between:1,5'],
            'justification' => ['nullable', 'string'],
        ]);

        $findingId = (int) $validated['finding_id'];
        $findingAssetId = ! empty($validated['finding_asset_id']) ? (int) $validated['finding_asset_id'] : null;

        if ($findingAssetId !== null) {
            $belongsToFinding = DB::table('finding_assets')
                ->where('id', $findingAssetId)
                ->where('finding_id', $findingId)
                ->exists();

            if (! $belongsToFinding) {
                return back()
                    ->withInput()
                    ->withErrors(['finding_asset_id' => 'The selected asset association does not belong to the chosen threat finding.']);
            }
        }

        $likelihood = (int) $validated['likelihood'];
        $impact = (int) $validated['impact'];
        $assetCriticality = (int) $validated['asset_criticality'];

        $score = round(($likelihood * 0.40 + $impact * 0.40 + $assetCriticality * 0.20) * 20, 2);
        $level = match (true) {
            $score >= 80.0 => 'critical',
            $score >= 60.0 => 'high',
            $score >= 40.0 => 'medium',
            default => 'low',
        };

        $assessment = DB::transaction(function () use ($findingId, $findingAssetId, $likelihood, $impact, $assetCriticality, $score, $level, $validated, $request): RiskAssessment {
            $record = RiskAssessment::create([
                'finding_id' => $findingId,
                'finding_asset_id' => $findingAssetId,
                'assessed_by' => $request->user()?->id,
                'likelihood' => $likelihood,
                'impact' => $impact,
                'asset_criticality' => $assetCriticality,
                'risk_score' => $score,
                'risk_level' => $level,
                'justification' => $validated['justification'] ?? null,
                'assessed_at' => now(),
            ]);

            DB::table('audit_logs')->insert([
                'user_id' => $request->user()?->id,
                'action' => 'risk_assessment.created',
                'entity_type' => 'risk_assessments',
                'entity_id' => $record->id,
                'old_values' => null,
                'new_values' => json_encode([
                    'finding_id' => $findingId,
                    'finding_asset_id' => $findingAssetId,
                    'risk_score' => $score,
                    'risk_level' => $level,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $record;
        });

        return redirect()
            ->route('threats.risk.show', $assessment->id)
            ->with('success', "Risk assessment recorded: {$score} ({$level}).");
    }
}
