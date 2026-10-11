<style>
    /* Profile card: long fields on the left, picture + Edit button pushed to the far right */
    .main .profile-row,
    .main-content .profile-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        column-gap: 40px;
        align-items: start;
        width: 100%;
    }

    .main .profile-fields,
    .main-content .profile-fields {
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 0;
        width: 100%;
        max-width: none;
    }

    .main .profile-fields .field-input,
    .main-content .profile-fields .field-input {
        width: 100%;
        max-width: none;
    }

    .main .profile-picture-block,
    .main-content .profile-picture-block {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
        width: 300px;
        margin: 0;
        justify-self: end;
    }

    /* Same gap between cards on student and lecturer, even if cards are wrapped in <form>s */
    .main .card,
    .main-content .dashboard-card {
        margin-bottom: 24px;
    }

    @media (max-width: 900px) {
        .main .profile-row,
        .main-content .profile-row {
            grid-template-columns: 1fr;
        }
        .main .profile-picture-block,
        .main-content .profile-picture-block {
            width: 100%;
            justify-self: center;
        }
    }
</style>