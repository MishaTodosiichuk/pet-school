export interface ContactType {
    code_edrpou?: string,
    zip_code?: string,
    address?: string,
    schedule?: string,
    email?: string,
    phone_number?: string,
    head_institution?: string,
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
