import { useId } from 'react'
import { Badge } from '../../components/Badge'
import { ErrorState, Loading } from '../../components/States'

export interface PickerOption {
  id: number
  primary: string
  secondary?: string
  /** To'ldirilsa variant tanlab bo'lmaydi va sabab ko'rsatiladi. */
  disabledReason?: string
}

interface PickerProps {
  label: string
  placeholder?: string
  hint?: string
  query: string
  onQueryChange: (value: string) => void
  options: PickerOption[]
  loading: boolean
  error?: unknown
  selected: PickerOption | null
  onSelect: (id: number) => void
  onClear: () => void
  fieldError?: string
  emptyText?: string
}

/**
 * Qidiriladigan tanlagich: oddiy kiritish maydoni + natijalar ro'yxati (har biri oddiy tugma).
 * Strelka tugmalari bilan boshqariladigan combobox o'rniga tab va Enter ishlatiladi:
 * ekran o'qigichlarda ham ishonchli ishlaydi.
 */
export function Picker({
  label,
  placeholder,
  hint,
  query,
  onQueryChange,
  options,
  loading,
  error,
  selected,
  onSelect,
  onClear,
  fieldError,
  emptyText = 'Hech narsa topilmadi',
}: PickerProps) {
  const id = useId()
  const labelId = `${id}-label`
  const errorId = `${id}-error`

  if (selected) {
    return (
      <div className="field">
        <span className="label" id={labelId}>
          {label}
        </span>
        <div className="picked" role="group" aria-labelledby={labelId}>
          <div>
            <strong>{selected.primary}</strong>
            {selected.secondary ? <span className="muted block">{selected.secondary}</span> : null}
          </div>
          <button type="button" className="btn btn-sm" onClick={onClear}>
            O'zgartirish
          </button>
        </div>
        {fieldError ? (
          <p id={errorId} className="field-error">
            {fieldError}
          </p>
        ) : null}
      </div>
    )
  }

  return (
    <div className={`field${fieldError ? ' field-invalid' : ''}`}>
      <label htmlFor={`${id}-q`}>{label}</label>
      <input
        id={`${id}-q`}
        type="search"
        value={query}
        placeholder={placeholder}
        autoComplete="off"
        aria-invalid={Boolean(fieldError)}
        aria-describedby={fieldError ? errorId : undefined}
        onChange={(event) => onQueryChange(event.target.value)}
      />
      {hint ? <p className="hint">{hint}</p> : null}

      <p className="sr-only" aria-live="polite">
        {loading ? 'Qidirilmoqda' : `${options.length} ta natija`}
      </p>

      {error ? (
        <ErrorState error={error} />
      ) : loading && options.length === 0 ? (
        <Loading label="Qidirilmoqda..." />
      ) : options.length === 0 ? (
        <p className="muted">{emptyText}</p>
      ) : (
        <ul className="picker-list">
          {options.map((option) => (
            <li key={option.id}>
              <button type="button" className="picker-option" disabled={Boolean(option.disabledReason)} onClick={() => onSelect(option.id)}>
                <span>
                  <strong>{option.primary}</strong>
                  {option.secondary ? <span className="muted block">{option.secondary}</span> : null}
                </span>
                {option.disabledReason ? <Badge tone="warn">{option.disabledReason}</Badge> : null}
              </button>
            </li>
          ))}
        </ul>
      )}

      {fieldError ? (
        <p id={errorId} className="field-error">
          {fieldError}
        </p>
      ) : null}
    </div>
  )
}
