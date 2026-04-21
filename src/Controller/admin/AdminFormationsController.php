<?php
namespace App\Controller\admin;

use App\Entity\Formation;
use App\Repository\CategorieRepository;
use App\Repository\FormationRepository;
use App\Repository\PlaylistRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdminFormationsController extends AbstractController
{
    private FormationRepository $formationRepository;
    private CategorieRepository $categorieRepository;
    private PlaylistRepository $playlistRepository;

    public function __construct(
        FormationRepository $formationRepository,
        CategorieRepository $categorieRepository,
        PlaylistRepository $playlistRepository
    ) {
        $this->formationRepository = $formationRepository;
        $this->categorieRepository = $categorieRepository;
        $this->playlistRepository = $playlistRepository;
    }

    #[Route('/admin/formations', name: 'admin.formations')]
    public function index(): Response
    {
        $formations = $this->formationRepository->findAll();
        $categories = $this->categorieRepository->findAll();
        return $this->render("admin/formations.html.twig", [
            'formations' => $formations,
            'categories' => $categories
        ]);
    }

    #[Route('/admin/formations/tri/{champ}/{ordre}/{table}', name: 'admin.formations.sort')]
    public function sort($champ, $ordre, $table = ""): Response
    {
        $formations = $this->formationRepository->findAllOrderBy($champ, $ordre, $table);
        $categories = $this->categorieRepository->findAll();
        return $this->render("admin/formations.html.twig", [
            'formations' => $formations,
            'categories' => $categories
        ]);
    }

    #[Route('/admin/formations/recherche/{champ}/{table}', name: 'admin.formations.findallcontain')]
    public function findAllContain($champ, Request $request, $table = ""): Response
    {
        $valeur = $request->get("recherche");
        $formations = $this->formationRepository->findByContainValue($champ, $valeur, $table);
        $categories = $this->categorieRepository->findAll();
        return $this->render("admin/formations.html.twig", [
            'formations' => $formations,
            'categories' => $categories,
            'valeur' => $valeur,
            'table' => $table
        ]);
    }

    #[Route('/admin/formation/add', name: 'admin.formation.add', methods: ['GET', 'POST'])]
    public function add(Request $request): Response
    {
        $formation = new Formation();
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('formation_form', $request->get('_token'))) {
                return $this->redirectToRoute('admin.formations');
            }
            return $this->handleFormation($request, $formation);
        }
        return $this->render("admin/formation.edit.html.twig", [
            'formation' => $formation,
            'playlists' => $this->playlistRepository->findAllOrderByName('ASC'),
            'categories' => $this->categorieRepository->findAll()
        ]);
    }

    #[Route('/admin/formation/{id}/edit', name: 'admin.formation.edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $formation = $this->formationRepository->find($id);
        if (!$formation) {
            return $this->redirectToRoute('admin.formations');
        }
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('formation_form', $request->get('_token'))) {
                return $this->redirectToRoute('admin.formations');
            }
            return $this->handleFormation($request, $formation);
        }
        return $this->render("admin/formation.edit.html.twig", [
            'formation' => $formation,
            'playlists' => $this->playlistRepository->findAllOrderByName('ASC'),
            'categories' => $this->categorieRepository->findAll()
        ]);
    }

    #[Route('/admin/formation/{id}/delete', name: 'admin.formation.delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $formation = $this->formationRepository->find($id);
        if ($formation && $this->isCsrfTokenValid('delete_formation_' . $id, $request->get('_token'))) {
            // Supprimer aussi de la playlist si nécessaire
            if ($formation->getPlaylist()) {
                $formation->getPlaylist()->removeFormation($formation);
            }
            $this->formationRepository->remove($formation);
        }
        return $this->redirectToRoute('admin.formations');
    }

    private function handleFormation(Request $request, Formation $formation): Response
    {
        $title = $request->get('title');
        $description = $request->get('description');
        $videoId = $request->get('videoId');
        $playlistId = $request->get('playlist');
        $publishedAt = $request->get('publishedAt');
        $categorieIds = $request->get('categories', []);

        // Contrôles de saisie
        if (empty($title)) {
            return $this->redirectToRoute('admin.formations');
        }

        // Vérifier que la date n'est pas postérieure à aujourd'hui
        if (!empty($publishedAt)) {
            $date = new \DateTime($publishedAt);
            if ($date > new \DateTime('now')) {
                return $this->redirectToRoute('admin.formations');
            }
            $formation->setPublishedAt($date);
        } else {
            $formation->setPublishedAt(null);
        }

        $formation->setTitle($title);
        $formation->setDescription($description);
        $formation->setVideoId($videoId);

        // Playlist
        if (!empty($playlistId)) {
            $playlist = $this->playlistRepository->find($playlistId);
            $formation->setPlaylist($playlist);
        } else {
            $formation->setPlaylist(null);
        }

        // Catégories : vider puis ré-ajouter
        foreach ($formation->getCategories()->toArray() as $categorie) {
            $formation->removeCategory($categorie);
        }
        foreach ($categorieIds as $catId) {
            $categorie = $this->categorieRepository->find($catId);
            if ($categorie) {
                $formation->addCategory($categorie);
            }
        }

        $this->formationRepository->add($formation);
        return $this->redirectToRoute('admin.formations');
    }
}
