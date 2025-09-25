<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use App\Repository\ProjectRepository;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
class Project
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type:'integer')]
    #[Groups(['project:read','project:list','task:read','user:read'])]
    private ?int $id = null;

    #[ORM\Column(type:'string', length:255)]
    #[Assert\NotBlank(message: 'El nombre no puede estar vacío')]
    #[Assert\Length(
        min: 4,
        minMessage: 'El nombre debe tener al menos {{ limit }} caracteres',
        max: 50,
        maxMessage: 'El nombre no puede tener más de {{ limit }} caracteres'
    )]
    #[Groups(['project:read','project:write','project:list','task:read','user:read'])]
    private ?string $name = null;

    #[ORM\Column(type:'text')]
    #[Assert\NotBlank(message: 'La descripción no puede estar vacía')]
    #[Assert\Length(
        min: 15,
        minMessage: 'La descripción debe tener al menos {{ limit }} caracteres',
        max: 500,
        maxMessage: 'La descripción no puede tener más de {{ limit }} caracteres'
    )]
    #[Groups(['project:read','project:write','user:read'])]
    private ?string $description = null;

    #[ORM\Column(type:'datetime')]
    #[Assert\NotBlank(message: 'La fecha de inicio no puede estar vacía')]
    #[Groups(['project:read','project:write'])]
    private ?\DateTimeInterface $startDate = null;

    #[ORM\Column(type:'datetime')]
    #[Assert\NotBlank(message: 'La fecha de fin no puede estar vacía')]
    #[Groups(['project:read','project:write'])]
    private ?\DateTimeInterface $endDate = null;

    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'projects')]
    #[ORM\JoinTable(name: 'project_user')]
    #[Groups(['project:read','project:write'])]
    private Collection $employees;

    #[ORM\OneToMany(mappedBy: 'project', targetEntity: Task::class, cascade: ['persist','remove'] )]
    #[Groups(['project:read'])]
    private Collection $tasks;

    public function __construct()
    {
        $this->employees = new ArrayCollection();
        $this->tasks = new ArrayCollection();
    }

    public function getId(): ?int 
    { 
        return $this->id; 
    }

    public function getName(): string 
    { 
        return $this->name; 
    }

    public function setName(string $name): self 
    { 
        $this->name = $name; 
        return $this; 
    }

    public function getDescription(): ?string 
    { 
        return $this->description; 
    }

    public function setDescription(?string $d): self 
    { 
        $this->description = $d; return $this; 
    }

    public function getStartDate(): ?\DateTimeInterface 
    { 
        return $this->startDate; 
    }

    public function setStartDate(?\DateTimeInterface $d): self 
    { 
        $this->startDate = $d; return $this; 
    }

    public function getEndDate(): ?\DateTimeInterface 
    { 
        return $this->endDate; 
    }

    public function setEndDate(?\DateTimeInterface $d): self 
    { 
        $this->endDate = $d; return $this; 
    }

    public function getEmployees(): Collection 
    { 
        return $this->employees; 
    }

    public function addEmployee(User $u): self 
    { 
        if(!$this->employees->contains($u)) { 
            $this->employees->add($u); 
            $u->addProject($this);
        } 
        return $this; 
    }

    public function removeEmployee(User $u): self 
    { 
    if($this->employees->removeElement($u)) {}
        return $this; 
    }

    public function getTasks(): Collection 
    { 
        return $this->tasks; 
    }
}
