# Project review: presentation and demo guide

This guide is for the team presenting ZeroHunt. Plan for **12 to 15 minutes**: about 3 minutes of explanation, 9 minutes of live demo and 3 minutes of questions.

## Before the review (10 minutes earlier)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open http://localhost/cybersecurity and sign in as `analyst` / `analyst123`.
3. **System status → Reset demo data**, then sign in again. The dashboard should show no investigations.
4. If you use Ollama: open it, check **System status** shows the model as ready, and click **Ask the LLM** once to warm the model up. The first call is the slowest.
5. Keep `data/samples/personal_information_form.png` ready in a file explorer window for the image upload.
6. Set the browser zoom to 100% and use full screen (F11).

## 1. Explain the problem (1 minute)

> "Signature-based tools only catch attacks they have seen before. A zero-day attack has no signature, so it slips through. Security analysts then have to hunt manually through huge volumes of logs. Our project uses a team of AI agents, powered by an LLM and RAG, to hunt for threats the way an analyst would, and to recognize behavior that matches nothing known."

## 2. Explain the idea (2 minutes)

Show the **Overview** page and the learning cycle strip at the bottom.

- **Evidence-centric**: every claim an agent makes must point to a real log event (the EV-… chips).
- **Six agents**, each with one job: interpret, correlate, retrieve, hypothesize, challenge, verify.
- **RAG**: before reasoning, the retrieval agent searches MITRE ATT&CK and past investigations and adds the best matches to the LLM prompt.
- **Continuous learning**: every result, including false alarms and disagreements, is stored and reused. The LLM is not retrained.

## 3. Live demo (9 minutes)

### Case 1: the zero-day (Novel)

**New investigation → Finance workstation: signed updater loads unknown module**

While the steps run, narrate each one:

- Step 1 tags indicators such as unsigned module, LSASS access, DNS TXT beaconing.
- Step 3 shows the retrieval results. There is **no strong match** in memory.
- Step 4 is the attack hypothesis with a chain of MITRE techniques.
- Step 5 tries to explain it away as normal activity and fails.
- Step 6: **Novel**, high confidence, high novelty.

Hover an EV chip to highlight the matching log line in the evidence panel. Open **View prompt** to show what the agent sends to the LLM.

### Case 2: the system learned (Known)

**Second finance workstation, same behavior two days later**

Point at step 3: case 1 now appears in **investigation memory** with a high similarity score. Verdict: **Known**.

> "Ten minutes ago this was a zero-day. Now the system recognizes it immediately, because it learned from the previous investigation."

### Case 3: false alarm (Rejected)

**Nightly backup job reads file servers**

Many logons and file reads look suspicious, but memory holds a similar rejected case and step 5 confirms the benign explanation. Verdict: **Rejected**.

> "Learning from false alarms is as important as learning from attacks. It reduces alert fatigue."

### Case 4: known technique (Known)

**VPN portal credential stuffing**: a straightforward match to MITRE techniques in the knowledge base.

### Case 5: disagreement (Uncertain)

**Developer laptop runs PowerShell download cradle**

Agents disagree, so the verdict is **Uncertain**. Click **Resolve the contradiction**, show the agent votes, and resolve it as an analyst (for example benign, with a note).

### Learning pages (1 minute)

- **Investigation memory**: validated, rejected and conflicting experience.
- **Novelty trajectories**: FIN-WS-114 rises slowly and crosses the novelty line.
- **Knowledge base**: search `dll side loading lsass` and show the ranking and adaptive weights.

### Privacy scanner (1 minute)

1. Paste text with an email, phone number and card number: they are found, masked and scored.
2. Upload `personal_information_form.png`: OCR extracts the text and finds the personal data.
3. Breach check `john.doe@example.com`: found in 2 fictional breaches.

## 4. Likely questions

Short answers are below. Full answers are in [Project-Viva-QA.pdf](Project-Viva-QA.pdf), and the plain-language explanations with situations are in [HOW-IT-WORKS.md](HOW-IT-WORKS.md).

| Question | Short answer |
|---|---|
| Is this an app or a website? | A web application: PHP and MySQL backend, opened in a browser, runs locally. |
| Which LLM? | Llama 3.2 3B (Meta), run locally through Ollama. Pre-trained, not trained by us. |
| Did you train the LLM? | No. We use RAG to give it knowledge, and investigation memory so it improves with experience. |
| Where is RAG used? | Step 3: vector search over MITRE ATT&CK and past investigations, results added to the prompt. |
| How are agents built? | Each agent is a PHP function with its own role prompt and input; the output of one feeds the next. |
| Where are the datasets from? | Sample logs follow the CICIDS2017 / LANL style; knowledge comes from MITRE ATT&CK. |
| What if Ollama is not running? | A built-in rule-based reasoner answers each step so the system keeps working. |
| How is a zero-day detected? | Strong malicious evidence plus high novelty: no match in threat intel, knowledge base or memory. |
