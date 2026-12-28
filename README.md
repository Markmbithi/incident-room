# Incident Room

A team of AI agents that investigates a simulated outage together, finds the root cause and proposes a fix a person must approve. Built with Laravel 13, the Laravel AI SDK, Vue 3 and Inertia.

![A finished investigation: the timeline of agents on the left, the report and its evidence on the right](docs/screenshot.png)

*A demo run. Its script stands in for the model. The lookups, checks and approval are real.*

## Try it

You need PHP 8.3+, Composer and Node 22+. Demo mode needs no API key and no database server.

```bash
git clone https://github.com/Markmbithi/incident-room.git
cd incident-room
composer setup      # prints the sign-in details at the end
composer dev
```

Open http://localhost:8000, sign in as the manager and choose an incident.

## How it works

```mermaid
flowchart TD
    A[Person starts an investigation] --> B[Queued job]
    B --> C[Incident Lead]
    C <--> D[Log Analyst]
    C <--> E[Deploy Analyst]
    C <--> F[Database Analyst]
    C <--> G[Runbook Agent]
    C --> H{Citation check}
    H -- refused, with the reason --> C
    H -- accepted --> I{Manager decides}
    I -- approve --> J[Simulated fix]
    I -- reject --> K[Nothing changes]
```

The lead has no access to evidence. It has to ask the right specialist a complete question, then use the answer to decide what to ask next. Each specialist is an [SDK sub-agent](https://laravel.com/docs/13.x/ai-sdk) with its own tools and prompt.

There are five incidents: a renamed setting, a dropped index, a job holding locks, too many queue workers and an expired certificate. Each has a red herring, such as a harmless release minutes before the outage. One has a log line that tries to give the agents orders.

## Rules the code enforces

These do not depend on the model following its prompt.

| Rule | Where |
|---|---|
| A report can only cite evidence that a tool returned in this investigation | `CaseFile`, `SubmitReport` |
| Seeing a change's title does not count. Its diff must have been read | `ListChanges`, `ReadChange` |
| Agents can propose a fix from a fixed list, but have no tool that applies one | `Fix`, `SubmitReport` |
| Only a manager can approve, and the first decision stands | `DecideFix` |
| Tools cannot read another incident or the answer key | `RoomTool` |
| The whole team shares one token budget, and each agent has a step limit | `RoomAgent` |
| The timeline comes from SDK events, so agents cannot skip or edit it | `RecordTeamActivity` |

## Use a real model

Set these in `.env`, then restart `composer dev`:

```ini
DEMO_MODE=false
ANTHROPIC_API_KEY=your-key
```

`AI_PROVIDER` accepts any text provider the SDK supports. `AI_SPECIALIST_MODEL` lets the specialists use a cheaper model than the lead.

## Is a team better than one agent?

That is worth measuring, not assuming. This command investigates every incident twice, once with the team and once with a single agent that has all the tools. It marks each report against an answer key.

```bash
php artisan room:evaluate --runs=3 --write
```

It uses paid API calls and writes the scores, tokens and times to `docs/EVALUATION.md`.

**Results: not run yet.** Demo runs are scripted, so the command refuses to score them.

## Tests

```bash
composer check
```

This runs Pint, Larastan and the test suite. The tests cover the full agent loop with a fake network, so they need no key. GitHub Actions runs them on SQLite and MySQL.

## Known limitations

- The incidents are small and hand-written. Solving them does not show that the team could handle a real outage.
- Specialists work one after another, not in parallel.
- The citation check proves that evidence was looked up. It cannot prove that the evidence supports the conclusion, which is why a person decides.
- The runbook search matches words, not meaning.

## How I used AI

Claude wrote the first version of this project, including its tests and this README, from my brief.

## License

[MIT](LICENSE)
