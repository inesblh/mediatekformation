<?php
namespace App\Controller\admin;

use App\Entity\Playlist;
use App\Repository\CategorieRepository;
use App\Repository\PlaylistRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdminPlaylistsController extends AbstractController
{
    private PlaylistRepository $playlistRepository;
    private CategorieRepository $categorieRepository;

    public function __construct(
        PlaylistRepository $playlistRepository,
        CategorieRepository $categorieRepository
    ) {
        $this->playlistRepository = $playlistRepository;
        $this->categorieRepository = $categorieRepository;
    }

    #[Route('/admin/playlists', name: 'admin.playlists')]
    public function index(): Response
    {
        $playlists = $this->playlistRepository->findAllOrderByName('ASC');
        $categories = $this->categorieRepository->findAll();
        return $this->render("admin/playlists.html.twig", [
            'playlists' => $playlists,
            'categories' => $categories
        ]);
    }

    #[Route('/admin/playlists/tri/{champ}/{ordre}', name: 'admin.playlists.sort')]
    public function sort($champ, $ordre): Response
    {
        switch ($champ) {
            case "name":
                $playlists = $this->playlistRepository->findAllOrderByName($ordre);
                break;
            case "nbformations":
                $playlists = $this->playlistRepository->findAllOrderByNbFormations($ordre);
                break;
            default:
                $playlists = $this->playlistRepository->findAllOrderByName('ASC');
        }
        $categories = $this->categorieRepository->findAll();
        return $this->render("admin/playlists.html.twig", [
            'playlists' => $playlists,
            'categories' => $categories
        ]);
    }

    #[Route('/admin/playlists/recherche/{champ}/{table}', name: 'admin.playlists.findallcontain')]
    public function findAllContain($champ, Request $request, $table = ""): Response
    {
        $valeur = $request->get("recherche");
        $playlists = $this->playlistRepository->findByContainValue($champ, $valeur, $table);
        $categories = $this->categorieRepository->findAll();
        return $this->render("admin/playlists.html.twig", [
            'playlists' => $playlists,
            'categories' => $categories,
            'valeur' => $valeur,
            'table' => $table
        ]);
    }

    #[Route('/admin/playlist/add', name: 'admin.playlist.add', methods: ['GET', 'POST'])]
    public function add(Request $request): Response
    {
        $playlist = new Playlist();
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('playlist_form', $request->get('_token'))) {
                return $this->redirectToRoute('admin.playlists');
            }
            return $this->handlePlaylist($request, $playlist);
        }
        return $this->render("admin/playlist.edit.html.twig", [
            'playlist' => $playlist
        ]);
    }

    #[Route('/admin/playlist/{id}/edit', name: 'admin.playlist.edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        $playlist = $this->playlistRepository->find($id);
        if (!$playlist) {
            return $this->redirectToRoute('admin.playlists');
        }
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('playlist_form', $request->get('_token'))) {
                return $this->redirectToRoute('admin.playlists');
            }
            return $this->handlePlaylist($request, $playlist);
        }
        return $this->render("admin/playlist.edit.html.twig", [
            'playlist' => $playlist
        ]);
    }

    #[Route('/admin/playlist/{id}/delete', name: 'admin.playlist.delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $playlist = $this->playlistRepository->find($id);
        if ($playlist && $this->isCsrfTokenValid('delete_playlist_' . $id, $request->get('_token'))) {
            // Ne supprimer que si aucune formation n'est rattachée
            if ($playlist->getFormations()->isEmpty()) {
                $this->playlistRepository->remove($playlist);
            }
        }
        return $this->redirectToRoute('admin.playlists');
    }

    private function handlePlaylist(Request $request, Playlist $playlist): Response
    {
        $name = $request->get('name');
        $description = $request->get('description');

        if (empty($name)) {
            return $this->redirectToRoute('admin.playlists');
        }

        $playlist->setName($name);
        $playlist->setDescription($description);

        $this->playlistRepository->add($playlist);
        return $this->redirectToRoute('admin.playlists');
    }
}
