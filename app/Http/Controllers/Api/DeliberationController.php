<?php

namespace App\Http\Controllers\Api;

use App\Enums\Decision;
use App\Http\Controllers\Controller;
use App\Http\Requests\OpenDeliberationRequest;
use App\Http\Requests\StoreCommitteeDecisionRequest;
use App\Http\Requests\StoreCureDecisionRequest;
use App\Http\Requests\ValidateDeliberationClassRequest;
use App\Http\Requests\ValidateDeliberationParishRequest;
use App\Http\Requests\ValidateDeliberationSiteRequest;
use App\Http\Resources\CatechesisYearResource;
use App\Http\Resources\DeliberationResource;
use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Models\Deliberation;
use App\Models\Enrollment;
use App\Models\Site;
use App\Services\DeliberationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Délibérations
 *
 * Ouverture de la délibération, décisions du comité, recalage du curé et validation hiérarchique.
 *
 * @authenticated
 */
class DeliberationController extends Controller
{
    /**
     * Lister les délibérations
     *
     * Vue par niveau, station ou paroisse : moyenne, taux de présence, décision automatique, décision du comité et décision finale.
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     */
    public function index(Request $request, DeliberationService $deliberationService): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Deliberation::class);

        return DeliberationResource::collection(
            $deliberationService->list(
                $request->user(),
                $request->integer('catechesis_year_id') ?: null,
                $request->integer('catechesis_class_id') ?: null,
                $request->integer('site_id') ?: null,
                $request->integer('level_id') ?: null,
            )
        );
    }

    /**
     * Ouvrir la délibération
     *
     * Le Directeur ouvre la délibération d'une classe, d'un niveau ou de l'année. Les résultats officiels sont alors calculés.
     */
    public function open(OpenDeliberationRequest $request, DeliberationService $deliberationService): CatechesisYearResource
    {
        $year = CatechesisYear::query()->findOrFail($request->integer('catechesis_year_id'));
        $this->authorize('openDeliberation', $year);

        return new CatechesisYearResource(
            $deliberationService->open(
                $request->user(),
                $year,
                $request->integer('catechesis_class_id') ?: null,
                $request->integer('level_id') ?: null,
                $request->validated('reason'),
            )
        );
    }

    /**
     * Saisir la décision du comité
     *
     * Le comité confirme ou modifie la décision automatique. Le motif est obligatoire en cas de modification. La date de réunion est obligatoire.
     *
     * @urlParam enrollment int required Identifiant de l'inscription. Example: 1
     */
    public function update(
        StoreCommitteeDecisionRequest $request,
        Enrollment $enrollment,
        DeliberationService $deliberationService,
    ): DeliberationResource {
        return new DeliberationResource(
            $deliberationService->recordCommitteeDecision(
                $request->user(),
                $enrollment,
                Decision::from($request->validated('decision')),
                $request->validated('committee_meeting_on'),
                $request->validated('reason'),
            )
        );
    }

    /**
     * Recaler la décision par le curé
     *
     * Le curé peut changer Admis en Refusé ou Refusé en Admis. Le motif est obligatoire (F-DELIB-3, RG-04).
     *
     * @urlParam enrollment int required Identifiant de l'inscription. Example: 1
     */
    public function cure(
        StoreCureDecisionRequest $request,
        Enrollment $enrollment,
        DeliberationService $deliberationService,
    ): DeliberationResource {
        return new DeliberationResource(
            $deliberationService->recordCureDecision(
                $request->user(),
                $enrollment,
                Decision::from($request->validated('decision')),
                $request->validated('reason'),
            )
        );
    }

    /**
     * Valider une classe
     *
     * Première étape de validation hiérarchique par le curé. La décision finale devient celle du curé s'il a recalé, sinon celle du comité (RG-05).
     */
    public function validateClass(
        ValidateDeliberationClassRequest $request,
        DeliberationService $deliberationService,
    ): JsonResponse {
        $class = CatechesisClass::query()->findOrFail($request->integer('catechesis_class_id'));
        $validation = $deliberationService->validateClass($request->user(), $class, $request->validated('reason'));

        return response()->json([
            'data' => [
                'catechesis_class_id' => $validation->catechesis_class_id,
                'validated_at' => $validation->validated_at,
            ],
        ]);
    }

    /**
     * Valider un site
     *
     * Deuxième étape : toutes les classes du site doivent déjà être validées.
     */
    public function validateSite(
        ValidateDeliberationSiteRequest $request,
        DeliberationService $deliberationService,
    ): JsonResponse {
        $year = CatechesisYear::query()->findOrFail($request->integer('catechesis_year_id'));
        $site = Site::query()->findOrFail($request->integer('site_id'));
        $validation = $deliberationService->validateSite($request->user(), $year, $site, $request->validated('reason'));

        return response()->json([
            'data' => [
                'catechesis_year_id' => $validation->catechesis_year_id,
                'site_id' => $validation->site_id,
                'validated_at' => $validation->validated_at,
            ],
        ]);
    }

    /**
     * Valider la paroisse
     *
     * Dernière étape de validation hiérarchique, après tous les sites.
     */
    public function validateParish(
        ValidateDeliberationParishRequest $request,
        DeliberationService $deliberationService,
    ): CatechesisYearResource {
        $year = CatechesisYear::query()->findOrFail($request->integer('catechesis_year_id'));

        return new CatechesisYearResource(
            $deliberationService->validateParish($request->user(), $year, $request->validated('reason'))
        );
    }
}
