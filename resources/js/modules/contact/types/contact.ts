export interface ContactType {
    code_edrpou: string,
    zip_code: string | null,
    address: string | null,
    schedule: string | null,
    email: string | null,
    phone_number: string | null,
    head_institution: string | null,
}

export interface ContactResponse {
    data: ContactType | null
}

export interface FeedbackFormType {
    name: string,
    email: string,
    phone: string,
    message: string,
    captcha: string,
}

// errors — помилки валідації за полями; порожні після успіху та збою сервера
export interface FeedbackResultType {
    isSent: boolean,
    errors: Record<string, string[]>,
}
