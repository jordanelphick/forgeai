const rawPayload = process.argv[2];

if (!rawPayload) {
  console.error(JSON.stringify({ status: "error", message: "Missing JSON payload argument." }));
  process.exit(1);
}

const payload = JSON.parse(rawPayload);
const {
  apiKey,
  prompt,
  model = "auto",
  repoUrl,
  startingRef = "main",
} = payload;

if (!apiKey || !prompt || !repoUrl) {
  console.error(JSON.stringify({ status: "error", message: "Missing required apiKey/prompt/repoUrl." }));
  process.exit(1);
}

try {
  let Agent;
  try {
    ({ Agent } = await import("@cursor/sdk"));
  } catch (error) {
    const message = error instanceof Error ? error.message : "Unknown SDK import error.";
    if (
      message.toLowerCase().includes("could not locate the bindings file")
      && message.toLowerCase().includes("sqlite3")
    ) {
      console.error(
        JSON.stringify({
          status: "error",
          message:
            "Cursor SDK runtime dependency missing: sqlite3 native bindings not found. Run `npm rebuild sqlite3` in the project root and retry website generation.",
        })
      );
      process.exit(1);
    }

    console.error(JSON.stringify({ status: "error", message }));
    process.exit(1);
  }

  const result = await Agent.prompt(prompt, {
    apiKey,
    model: { id: model },
    cloud: {
      repos: [
        {
          url: repoUrl,
          startingRef,
        },
      ],
      autoCreatePR: false,
      skipReviewerRequest: true,
    },
  });

  console.log(
    JSON.stringify({
      status: result.status === "finished" ? "completed" : "error",
      agent_id: result.agentId ?? null,
      run_id: result.id ?? null,
      message: result.result ?? null,
      generated_branch: result.git?.branches?.[0]?.branch ?? null,
    })
  );
} catch (error) {
  console.error(
    JSON.stringify({
      status: "error",
      message: error instanceof Error ? error.message : "Unknown agent execution error.",
    })
  );
  process.exit(1);
}
