const questionnaireForm = document.querySelector(".adaspace-questionnaire__form");
const progressBar = document.querySelector(".adaspace-questionnaire__progress-track");
const progressFill = document.querySelector(".adaspace-questionnaire__progress-bar");
const progressCount = document.querySelector("#questionnaire-progress-count");

if (questionnaireForm && progressBar && progressFill && progressCount) {
    const questionGroups = Array.from(questionnaireForm.querySelectorAll("fieldset"));

    const updateProgress = () => {
        const answeredCount = questionGroups.filter((group) =>
            group.querySelector('input[type="radio"]:checked, input[type="checkbox"]:checked')
        ).length;
        const percentage = questionGroups.length
            ? (answeredCount / questionGroups.length) * 100
            : 0;

        progressFill.style.width = `${percentage}%`;
        progressBar.setAttribute("aria-valuenow", String(answeredCount));
        progressCount.textContent = `${answeredCount} de ${questionGroups.length} perguntas respondidas`;
    };

    questionnaireForm.addEventListener("change", updateProgress);
    updateProgress();
}
