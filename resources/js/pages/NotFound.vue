<template>
    <div class="unfounded-block">
        <div class="unfounded-content">
            <h1 class="unfounded-title">
                404 - Сторінку не знайдено
            </h1>

            <p class="unfounded-text">
                На жаль, такої сторінки не існує або її було перенесено.
            </p>

            <RouterLink to="/" class="el-button el-button--warning button-contacts">
                Перейти на головну
            </RouterLink>
        </div>
    </div>
</template>

<style scoped lang="scss">
.unfounded-block {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 400px;
    text-align: center;

    .unfounded-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: $space-4;
    }

    .unfounded-title {
        color: $color-gray-700;
        margin: 0;
    }

    .unfounded-text {
        font-size: $font-size-md;
        color: $color-gray-500;
        margin: 0;
    }

    // На вузьких екранах (320px) кнопка не ширша за контент, інакше з'являється горизонтальний скрол.
    // Темний текст дає глобальний .el-button--warning (App.vue)
    .button-contacts {
        width: 100%;
        max-width: 363px;
        height: 48px;
        font-weight: 500;
        text-decoration: none;
    }
}
</style>
