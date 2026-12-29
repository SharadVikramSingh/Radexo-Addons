# Chatbot

Answers visitor questions in a chat window on the website. First with your prepared answers and, if you like, also with AI. Without AI the chatbot costs nothing and sends nothing to other companies.

![Chatbot on the website](assets/help/chat-en.webp)

## Start in three steps

1. Open **Chatbot**. The first time, it looks through your website by itself and creates questions with answers. Please have a quick look at the list.
2. **Chatbot → Settings**: check the contact page, adjust colours and texts.
3. Tick **Show the chatbot on the website** and save.

## What does the chatbot do on a new website?

- **Without AI**: it copies questions with answers that are already on your pages, for example from FAQ sections, and finds the contact page. This is free and nothing is sent anywhere.
- **With AI**: click **Let AI write questions** under **Answers**. The AI reads the chosen pages and writes up to five suggestions per page. Visitors only see them after your approval. Every page is one paid request.
- After that the chatbot only replies with your answers and, if switched on, with AI answers from the texts of this website. For other topics it shows the contact options.
- It reads the content of the blocks on public pages. It does not read texts that are only in the template or in your own database tables, for example news or products. Create your own answers for those.

## Answers

![List of answers](assets/help/answers-en.webp)

1. Create a **New answer**.
2. **Take over questions from the website**: finds questions with answers that are still missing.
3. **Try it**: enter a question and see what the chatbot answers.
4. **Active**: switch an answer on or off.

![Edit an answer](assets/help/answer-en.webp)

1. **Question**: the way visitors ask it.
2. **Other wordings and keywords**: the more, the better the answer is found. The chatbot recognises small typing mistakes by itself.
3. **Answer**: keep it short. `**bold**`, lists with `- ` and links are possible. `[Contact](11)` points to the page with the ID 11.
4. **At the start of the chat**: up to four questions per language appear as buttons.

How the chatbot decides:

- If one answer clearly fits, it is shown.
- If several are possible, visitors choose. If they have already agreed to AI, it answers right away.
- If nothing fits, it offers the contact page and WhatsApp, or the AI if it is switched on.

## Visitor questions

![Visitor questions](assets/help/questions-en.webp)

Here you see what is still missing. **Create answer** (1) turns a question into a new answer.

## Settings

![Settings](assets/help/settings-en.webp)

1. Switch the chatbot on or off.
2. Colours that match the website.
3. **Distance from the bottom**: choose a bigger number if there is already another button.
4. **Contact page** and **WhatsApp number** for questions without an answer.

Tip: a link to `#chat` opens the chat window, for example from a button.

## AI answers (optional)

You choose which AI answers:

| Choice | Company | Create a key |
|---|---|---|
| Claude | Anthropic, USA | [platform.claude.com](https://platform.claude.com/) |
| ChatGPT | OpenAI, USA | [platform.openai.com](https://platform.openai.com/api-keys) |
| Gemini | Google, USA | [aistudio.google.com](https://aistudio.google.com/apikey) |
| Mistral | Mistral AI, France | [console.mistral.ai](https://console.mistral.ai/) |
| Other provider | any "OpenAI compatible" interface, also your own server | from the provider |

![Switch on AI](assets/help/ai-en.webp)

1. Tick **Switch on AI answers**.
2. Choose the **Provider**.
3. Paste the **key (API key)**. You create it in your account with the provider. Set a spending limit there too, if available.
4. Choose the **Model** and save. The chatbot checks the key and loads the list of models.

Good to know:

- A subscription such as ChatGPT Plus is usually not enough. The interface is billed separately, the prices are linked on the page.
- You can change at any time. Every provider keeps its own key, and visitors are asked again.
- The AI is only asked if no prepared answer fits **and** the visitor agrees. The name of the company is shown first.
- It receives the question, the last messages of the chat and matching texts of public pages, and is told to use nothing else. Mistakes are still possible. AI answers are marked and listed under **Visitor questions**.
- Gemini: with the free access, Google uses the questions for its own products. Use the paid access for a public website.
- Claude: if the model declines a harmless question by mistake, a second model answers automatically with Opus and Sonnet. With Opus 5.6, Anthropic stores requests for 30 days.
- If there is no answer after 25 seconds, the visitor sees the contact options. If a model is often slow or overloaded, choose a smaller one. The page **AI** shows the reason.
- The daily limit protects against high costs.

## Privacy

- No cookies. The conversation is only kept in the open browser tab (sessionStorage), and only once somebody uses the chat.
- Stored are question, language, time and result, with AI also the answer. They are deleted after the number of days in the settings.
- IP addresses are not stored, only an encrypted code against misuse. It is removed after one day at the next clean-up.
- Add the chatbot to your privacy policy, with AI also the chosen company and its country as a recipient. If in doubt, have the text checked by a lawyer.

## The chatbot does not appear?

- Is it switched on in the **Settings**?
- The template must end with `</body>`.
- Clear the browser cache, and reload the page after an update.

## Install

Upload the folder `chatbot` to `redaxo/src/addons/`, then click **install** in the backend under **AddOns**.

Uninstalling deletes the settings and the key. Answers and questions stay in the tables `rex_chatbot_answer` and `rex_chatbot_question`, so nothing gets lost by accident.
