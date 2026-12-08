import * as React from 'react';
import AdminState, { InstallationState } from '../reducers/AdminState';

export interface IFormProps {
    data: AdminState;
    onCopyText(textValue: string): void;
    onDateSelectorInputchange(stateKey: string, event: React.SyntheticEvent<HTMLInputElement>): void;
    onGenerateRandomSyncToken(event: React.SyntheticEvent<HTMLAnchorElement>): void;
    onToggleState(stateKey: string): void;
    onInputChange(stateKey: string, event: React.SyntheticEvent<HTMLInputElement>): void;
    onSubmitExportCommentsForm(event: React.SyntheticEvent<HTMLFormElement>): void;
    onSubmitManualSyncForm(event: React.SyntheticEvent<HTMLFormElement>): void;
    onSubmitSiteForm(event: React.SyntheticEvent<HTMLFormElement>): void;
    onSubmitBoardsForm(event: React.SyntheticEvent<HTMLFormElement>): void;
    onSubmitSyncConfigForm(event: React.SyntheticEvent<HTMLFormElement>): void;
    onUpdateInstallationState(newState: InstallationState): void;
    onUseCommentsShortnameForBoards(shortname: string, event: React.SyntheticEvent<HTMLButtonElement>): void;
}
