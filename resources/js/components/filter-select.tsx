import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from './ui/select';

type FilterSelectProps = {
    options: { label: string; value: string }[];
    value: string;
    onChange: (value: string | null) => void;
    label: string;
};

export default function FilterSelect({
    options,
    value,
    onChange,
    label,
}: FilterSelectProps) {
    return (
        <Select items={options} value={value} onValueChange={onChange}>
            <SelectTrigger className="w-full" aria-label={label}>
                <SelectValue />
            </SelectTrigger>

            <SelectContent alignItemWithTrigger={false}>
                <SelectGroup>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectGroup>
            </SelectContent>
        </Select>
    );
}
