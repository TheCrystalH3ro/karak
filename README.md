# Karak

Karak is a Symfony-based backend project for the table game "Karak".
The repository is currently being used as a learning space to explore how a game backend can be structured around domain logic, persistence, authentication, messaging, and testing.

## Overview

This project focuses on building a backend that can support core game flow concepts such as:

- player and game-session management,
- dungeon and tile-based game state,
- movement and action processing,
- combat resolution,
- and event-driven processing where appropriate.

The codebase is still evolving, but it already shows a clear separation between controllers, services, repositories, persistence abstractions, and tests.

## What the project currently covers

The current implementation includes:

- authentication and registration flows through `AuthController` and `AuthService`
- JWT-based authentication
- dungeon/game flow handling through `DungeonController` and `DungeonService`
- movement processing via `MoveRequest`, `MoveCommand`, `MoveMessageHandler`, and `ProcessMoveService`
- combat resolution through `CombatResolver`
- persistence with Doctrine repositories and a unit-of-work abstraction
- event dispatching and listeners for game-related actions
- Mercure integration hooks for live-subscription-style flows
- PHPUnit-based tests across services, repositories, requests, and serializers

## Technology stack

The project is built with the following technologies:

- PHP 8.2
- Symfony 7.4
- Doctrine ORM
- Doctrine Migrations
- Messenger component with AMQP support
- Mercure Bundle
- Lexik JWT Authentication Bundle
- Symfony Validator, Serializer, UID, Lock, and Property Access
- PHPUnit for automated testing

## Architecture

The project follows a practical layered structure:

- Controllers receive HTTP requests and delegate work to services
- Services contain the application/domain logic
- Repositories abstract persistence concerns
- Unit of Work helps manage transactional state changes
- Messages and events are used to decouple parts of the workflow

This structure makes it easier to evolve the system as the domain grows and new requirements are introduced.

## Project structure

```text
src/
  Controller/
  Service/
  Message/
  MessageHandler/
  Events/
  EventHandler/
  EventListener/
  Entity/
  Repository/
  Persistence/
  Factory/
  Exceptions/
  Requests/
  Serializer/

tests/
  Request/
  Service/
  Repository/
  Game/
  Persistence/
  Serializer/
```

## Main domain areas

### Authentication

The authentication layer is implemented through:

- `AuthController`
- `AuthService`
- JWT-based token handling

### Game flow

The game flow is centered around:

- `DungeonService`
- `ProcessMoveService`
- `CombatResolver`
- `DungeonManager`

### Messaging

The project already includes message-driven processing for movement-related workflows:

- `MoveCommand`
- `MoveMessageHandler`
- `PlayerMovedEvent`

### Persistence

Persistence is handled through:

- Doctrine repositories
- repository interfaces
- a unit-of-work abstraction
- and test doubles for repository behavior

## Getting started

### Requirements

- PHP 8.2+
- Composer
- A configured database backend supported by Doctrine
- A working Symfony environment

### Installation

```bash
composer install
```

### Configure environment

Set up your environment variables, especially the database connection and any messaging-related settings.

### Run database migrations

```bash
php bin/console doctrine:migrations:migrate
```

### Run tests

```bash
php bin/phpunit
```

## Testing

The repository contains PHPUnit tests for several areas, including:

- request handling,
- service behavior,
- repositories,
- persistence behavior,
- serializer behavior,
- and game logic.

This helps keep the project grounded in behavior-driven development and makes it easier to evolve safely.
