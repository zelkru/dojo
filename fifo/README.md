# fifo

Bus terminal manager (BusNovaTech in the UI) with Swing dialogs. Linked lists, priority queues and a weighted directed graph with Dijkstra are written from scratch.

- Tickets are queued by bus type (priority, direct, normal), then assigned to a bus and charged on boarding.
- State is saved to JSON and text files in the working directory.
- Exchange rate comes from the Costa Rica Central Bank (BCCR) web service.

## Run

Needs JDK 23 and Maven.

```bash
mvn compile exec:java
```

The first launch asks for the terminal name, bus count and two users, and saves them to `config.json`.

Boarding and the exchange rate query need BCCR credentials: replace the `BCCR_NOMBRE`, `BCCR_EMAIL` and `BCCR_TOKEN` placeholders in `ServicioBCCR.java` and `GestionTipoCambio.java`. Without them, boarding is cancelled.
