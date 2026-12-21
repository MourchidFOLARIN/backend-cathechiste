<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttestationResource;
use App\Models\Attestation;
use App\Models\Catechumen;
use App\Services\AccessScope;
use App\Services\AttestationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Attestations
 *
 * Attestations PDF de niveau 5, conservées et re-téléchargeables après clôture (F-CONS-4).
 *
 * @authenticated
 */
class AttestationController extends Controller
{
    /**
     * Lister les attestations
     *
     * @queryParam catechumen_id int Filtrer par catéchumène. Example: 1
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Attestation::class);

        $attestations = Attestation::query()
            ->with('catechumen')
            ->when($request->integer('catechumen_id'), fn ($query, $id) => $query->where('catechumen_id', $id))
            ->when($request->integer('catechesis_year_id'), fn ($query, $id) => $query->where('catechesis_year_id', $id))
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Attestation $attestation) => $accessScope->canViewCatechumen($request->user(), $attestation->catechumen))
            ->values();

        return AttestationResource::collection($attestations);
    }

    /**
     * Afficher une attestation
     *
     * @urlParam attestation int required Identifiant de l'attestation. Example: 1
     */
    public function show(Attestation $attestation): AttestationResource
    {
        $this->authorize('view', $attestation);

        return new AttestationResource($attestation);
    }

    /**
     * Télécharger le PDF
     *
     * Restitue l'attestation au format PDF. Le fichier est régénéré à partir du snapshot figé s'il n'est plus disponible.
     *
     * @urlParam attestation int required Identifiant de l'attestation. Example: 1
     *
     * @response 200 scenario="PDF" <<binary>>
     */
    public function download(Attestation $attestation, AttestationService $attestationService): Response
    {
        $this->authorize('download', $attestation);

        $filename = $attestation->number.'.pdf';

        return response($attestationService->pdfContents($attestation), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Attestation d'un catéchumène
     *
     * @urlParam catechumen int required Identifiant du catéchumène. Example: 1
     */
    public function forCatechumen(Catechumen $catechumen): JsonResponse
    {
        $this->authorize('view', $catechumen);

        $attestation = Attestation::query()
            ->where('catechumen_id', $catechumen->id)
            ->latest('id')
            ->firstOrFail();

        $this->authorize('view', $attestation);

        return (new AttestationResource($attestation))->response();
    }
}
