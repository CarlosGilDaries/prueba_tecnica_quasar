<?php

namespace App\Entity;

use App\Enum\TaskStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use App\Repository\TaskRepository;

#[ORM\Entity(repositoryClass: TaskRepository::class)]
class Task
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type:'integer')]
    #[Groups(['task:read','project:read', 'user:read'])]
    private ?int $id = null;

    #[ORM\Column(type:'string', length:255)]
    #[Assert\NotBlank(message: 'El título no puede estar vacío')]
    #[Assert\Length(
        min: 4,
        minMessage: 'El título debe tener al menos {{ limit }} caracteres',
        max: 50,
        maxMessage: 'El título no puede tener más de {{ limit }} caracteres'
    )]
    #[Groups(['task:read','task:write','project:read', 'user:read'])]
    private ?string $title = null;

    #[ORM\Column(type:'text')]
    #[Assert\NotBlank(message: 'La descripción no puede estar vacía')]
    #[Assert\Length(
        min: 15,
        minMessage: 'La descripción debe tener al menos {{ limit }} caracteres',
        max: 500,
        maxMessage: 'La descripción no puede tener más de {{ limit }} caracteres'
    )]
    #[Groups(['task:read','task:write','user:read'])]
    private ?string $description = null;

    #[ORM\Column(type:'string', enumType: TaskStatus::class, length:50)]
    #[Groups(['task:read','task:write','project:read'])]
    private TaskStatus $status;

    #[ORM\Column(type:'datetime')]
    #[Assert\NotBlank(message: 'La fecha de inicio no puede estar vacía')]
    #[Groups(['task:read'])]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type:'datetime')]
    #[Assert\NotBlank(message: 'La fecha de fin no puede estar vacía')]
    #[Groups(['task:read','task:write'])]
    private ?\DateTimeInterface $dueDate = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'tasks')]
    #[ORM\JoinColumn(nullable:true)]
    #[Groups(['task:read','task:write'])]
    private ?User $assignee = null;

    #[ORM\ManyToOne(targetEntity: Project::class, inversedBy: 'tasks')]
    #[ORM\JoinColumn(nullable:false)]
    #[Groups(['task:read','task:write'])]
    private Project $project;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { 
        return $this->id; 
    }

    public function getTitle(): string { 
        return $this->title; 
    }

    public function setTitle(string $t): self 
    { 
        $this->title = $t; 
        return $this; 
    }

    public function getDescription(): ?string 
    { 
        return $this->description;
    }

    public function setDescription(?string $d): self
    { 
        $this->description = $d; 
        return $this; 
    }

    public function getStatus(): TaskStatus
    { 
        return $this->status; 
    }

    public function setStatus(TaskStatus $s): self 
    { 
        $this->status = $s; 
        return $this; 
    }

    public function getCreatedAt(): \DateTimeInterface 
    { 
        return $this->createdAt; 
    }

    public function setCreatedAt(?\DateTimeInterface $d): self 
    { 
        $this->createdAt = $d; 
        return $this; 
    }

    public function getDueDate(): ?\DateTimeInterface 
    { 
        return $this->dueDate; 
    }

    public function setDueDate(?\DateTimeInterface $d): self 
    { 
        $this->dueDate = $d; 
        return $this; 
    }

    public function getAssignee(): ?User 
    { 
        return $this->assignee; 
    }

    public function setAssignee(?User $u): self 
    { 
        $this->assignee = $u; 
        return $this; 
    }

    public function getProject(): Project 
    { 
        return $this->project; 
    }

    public function setProject(Project $p): self 
    { 
        $this->project = $p; 
        return $this; 
    }
}
