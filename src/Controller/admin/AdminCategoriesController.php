<?php
namespace App\Controller\admin;

use App\Entity\Categorie;
use App\Repository\CategorieRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdminCategoriesController extends AbstractController
{
    private CategorieRepository $categorieRepository;

    public function __construct(CategorieRepository $categorieRepository)
    {
        $this->categorieRepository = $categorieRepository;
    }

    #[Route('/admin/categories', name: 'admin.categories')]
    public function index(): Response
    {
        $categories = $this->categorieRepository->findAll();
        return $this->render("admin/categories.html.twig", [
            'categories' => $categories
        ]);
    }

    #[Route('/admin/categorie/add', name: 'admin.categorie.add', methods: ['POST'])]
    public function add(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('categorie_form', $request->get('_token'))) {
            return $this->redirectToRoute('admin.categories');
        }

        $name = trim($request->get('name', ''));
        if (empty($name)) {
            return $this->redirectToRoute('admin.categories');
        }

        // Vérifier que le nom n'existe pas déjà
        $existing = $this->categorieRepository->findOneBy(['name' => $name]);
        if ($existing) {
            return $this->redirectToRoute('admin.categories');
        }

        $categorie = new Categorie();
        $categorie->setName($name);
        $this->categorieRepository->add($categorie);

        return $this->redirectToRoute('admin.categories');
    }

    #[Route('/admin/categorie/{id}/delete', name: 'admin.categorie.delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $categorie = $this->categorieRepository->find($id);
        if ($categorie && $this->isCsrfTokenValid('delete_categorie_' . $id, $request->get('_token'))) {
            // Ne supprimer que si elle n'est rattachée à aucune formation
            if ($categorie->getFormations()->isEmpty()) {
                $this->categorieRepository->remove($categorie);
            }
        }
        return $this->redirectToRoute('admin.categories');
    }
}
