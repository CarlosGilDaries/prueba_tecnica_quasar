<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read', 'project:read', 'task:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique:true)]
    #[Assert\NotBlank(message: 'El email no puede estar vacío')]
    #[Assert\Email(message: 'El email debe ser un email válido')]
    #[Groups('user:read', 'user:write', 'project:read', 'task:read')]
    private ?string $email = null;

    #[ORM\Column(type: 'json')]
    #[Groups(['user:read'])]
    private ?array $roles = [];

    #[ORM\Column(type: 'string')]
    private ?string $password = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank(message: 'El nombre no puede estar vacío')]
    #[Assert\Length(
        min: 4,
        minMessage: 'El nombre debe tener al menos {{ limit }} caracteres',
        max: 50,
        maxMessage: 'El nombre no puede tener más de {{ limit }} caracteres'
    )]
    #[Groups(['user:read', 'user:write', 'project:read', 'task:read'])]
    private ?string $fullName = null;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    #[Assert\Length(
        min: 4,
        minMessage: 'El puesto debe tener al menos {{ limit }} caracteres',
        max: 50,
        maxMessage: 'El puesto no puede tener más de {{ limit }} caracteres'
    )]
    #[Groups(['user:read','user:write'])]
    private ?string $position = null;

    #[ORM\ManyToMany(targetEntity: Project::class, mappedBy: 'employees')]
    #[Groups(['user:read'])]
    private Collection $projects;

    #[ORM\OneToMany(mappedBy: 'assignee', targetEntity: Task::class)]
    #[Groups(['user:read'])]
    private Collection $tasks;

    public function __construct()
    {
        $this->projects = new ArrayCollection();
        $this->tasks = new ArrayCollection();
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;
        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function eraseCredentials() 
    {
        // abstract
    }

    public function getFullName(): string 
    { 
        return $this->fullName; 
    }

    public function setFullName(string $fullName): self 
    { 
        $this->fullName = $fullName; 
        return $this; 
    }

    public function getPosition(): ?string 
    { 
        return $this->position; 
    }

    public function setPosition(?string $position): self 
    { 
        $this->position = $position; 
        return $this; 
    }

    public function getProjects(): Collection 
    { 
        return $this->projects; 
    }

    public function addProject(Project $project): self 
    { 
        if(!$this->projects->contains($project)) { 
            $this->projects->add($project); 
            $project->addEmployee($this); 
        } 
        return $this; }
    
    public function removeProject(Project $project): self 
    { 
        if($this->projects->removeElement($project)) { 
                $project->removeEmployee($this); 
            }
            return $this; 
    }
 
    public function getTasks(): Collection 
    {
         return $this->tasks; 
    }

    public function addTask(Task $task): self
    {
        if (!$this->tasks->contains($task)) {
            $this->tasks->add($task);
            $task->setAssignee($this);
        }
        return $this;
    }

    public function removeTask(Task $task): self
    {
        if ($this->tasks->removeElement($task)) {
            if ($task->getAssignee() === $this) {
                $task->setAssignee(null);
            }
        }
        return $this;
    }
}
